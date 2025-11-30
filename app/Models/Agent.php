<?php


namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use App\Scopes\AgentScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Dcat\Admin\Traits\ModelTree;

class Agent extends Model
{
    use ModelTree;

    protected $table = "users";
    protected $primaryKey = 'user_id';
    protected $guarded = [];
    // 模型树
    protected $titleColumn = 'username';
    protected $parentColumn = 'pid';

    public function getOrderColumn()
    {
        return null;
    }

    // 只获取代理列表
    protected static function boot()
    {

        parent::boot();
        static::addGlobalScope('is_agency', function (Builder $builder) {
            $builder->where('is_agency', '=', 1);
        });
    }


    //用户认证
    const user_auth_level_wait = 0;
    const user_auth_level_primary = 1;
    const user_auth_level_top = 2;
    public static $userAuthMap = [
        self::user_auth_level_wait => '未认证',
        self::user_auth_level_primary => '初级认证',
        self::user_auth_level_top => '高级认证',
    ];
    /* public function getStatusTextAttribute()
    {
        return self::$userStatusMap[$this->status];
    }*/

    //用户身份
    const user_identity_common = 1;
    const user_identity_common2 = 2;
    const user_identity_common3 = 3;
    const user_identity_common4 = 4;
    public static $userIdentityMap = [
        self::user_identity_common => '普通用户',
        self::user_identity_common2 => '一级代理',
        self::user_identity_common3 => '二级代理',
        self::user_identity_common4 => '三级代理',
    ];

    public function getUserIdentityTextAttribute()
    {
        return self::$userIdentityMap[$this->user_identity];
    }


    //用户状态
    const user_status_freeze = 0; //冻结
    const user_status_normal = 1; //正常
    public static $userStatusMap = [
        self::user_status_freeze => '未激活',
        self::user_status_normal => '正常',
    ];


    const agent_code0 = 0;
    const agent_code1 = 1;
    const agent_code2 = 2;
    const agent_code3 = 3;
    const agent_code4 = 4;

    public static $grade = [
        //        self::agent_code0 => '超级管理员',
        self::agent_code0 => 'A1',
        self::agent_code1 => 'A2',
        self::agent_code2 => "A3",
        self::agent_code3 => "A4",
        self::agent_code4 => "A5",
    ];

    static function getUser($id)
    {
        $agent = Agent::all()->toArray();
        $res = self::getChildren($agent, $id);

        return $res;
    }

    static function getChildren($data, $pid, $tmp = [])
    {
        foreach ($data as $v) {
            if ($v['pid'] == $pid) {
                $tmp[] = $v['user_id'];
                $tmp = self::getChildren($data, $v['user_id'], $tmp);
            }
        }
        return $tmp;
    }

    //获取传入的分类的无限子类ids
    public static function getSubAgentIds($id)
    {
        $items = self::query()->where('is_agency', 1)->select('id', 'pid')->get();

        if (blank($items)) {
            return [];
        } else {
            $items = $items->toArray();
        }

        $subIds = get_tree_child($items, $id);

        return $subIds;
    }

    //获取最下级基础代理IDS
    public static function getBaseAgentIds($id, $deep = 4)
    {
        $items = self::query()->where('is_agency', 1)->select('id', 'pid', 'deep')->get();
        if (blank($items)) return [];

        // $agent = $items->where('id',$id)->first();
        // return [$id];
        // if($agent['deep'] == 4) return [$id];

        $items = $items->toArray();

        $subIds = get_agent_child($items, $id);
        $subIds[] = $id;

        return $subIds;
    }
    //    public static function getBaseAgentIds($id,$deep = 4)
    //    {
    //        $items = self::query()->where('is_agency',1)->select('id','pid','deep')->get();
    //        if(blank($items)) return [];
    //
    //        $agent = $items->where('id',$id)->first();
    //        if($agent['deep'] == 4) return [$id];
    //
    //        $items = $items->toArray();
    //
    //        $subIds = get_agent_child($items,$id,$deep);
    //
    //        return $subIds;
    //    }

    public function parent()
    {
        return $this->belongsTo('App\Models\Agent', 'pid', 'id');
    }

    public function children()
    {
        return $this->hasMany('App\Models\Agent', 'referrer', 'user_id');
    }

    public function direct_user_count()
    {
        return $this->children()->count();
    }

    // 关联代理信息表
    public function agent_user()
    {
        return $this->hasOne(AgentUser::class, 'id', 'user_id');
    }

    public function scopeWithWalletBetRechargeWithdraw($q)
    {
        //用户总余额（包含余额，提款未处理资金，以及挖坑金额）
        $walletSub = UserWallet::query()
            ->selectRaw('user_id, SUM(usable_balance + freeze_balance) AS total_balance')
            ->where('coin_name', 'USDT')
            ->groupBy('user_id');
        //下单总额（实际下注金额/只记录下注金额）
        $betSub = SecondOrder::query()
            ->selectRaw('user_id, SUM(amount) AS bet_amount, SUM(charge) AS bet_charge,SUM(profit) as  bet_profit')
            ->groupBy('user_id');
        //充值
        $rechargeAllSub = Recharge::query()
            ->selectRaw('user_id, SUM(amount) AS total_recharge_all')
            ->where('status', 1) // 可选：仅成功充值
            ->groupBy('user_id');

        // 实际充值总额（仅客户真实订单：type = 1）
        $rechargeActualSub = Recharge::query()
            ->selectRaw('user_id, SUM(amount) AS total_recharge_actual')
            ->where('status', 1)                 // 同上
            ->where('type', 1)                   // 关键：实际充值
            ->groupBy('user_id');


        //充值
        $withdrawSub = Withdraw::query()
            ->selectRaw('user_id, SUM(amount) AS total_withdraw_all')
            ->groupBy('user_id');

        // 实际充值总额（仅客户真实订单：type = 1）
        $withdrawActualSub = Withdraw::query()
            ->selectRaw('user_id, SUM(amount) AS total_withdraw_actual')
            ->where('status', 1)                 // 同上
            ->groupBy('user_id');

        return $q
            ->leftJoinSub($walletSub, 'uw', 'uw.user_id', '=', 'users.user_id')
            ->leftJoinSub($betSub, 'so', 'so.user_id', '=', 'users.user_id')
            ->leftJoinSub($rechargeAllSub, 'ur1', 'ur1.user_id', '=', 'users.user_id')
            ->leftJoinSub($rechargeActualSub, 'ur2', 'ur2.user_id', '=', 'users.user_id')
            ->leftJoinSub($withdrawSub, 'w1', 'w1.user_id', '=', 'users.user_id')
            ->leftJoinSub($withdrawActualSub, 'w2', 'w2.user_id', '=', 'users.user_id')
            ->addSelect('users.*')
            ->addSelect(DB::raw('COALESCE(uw.total_balance,0)           AS total_balance'))
            ->addSelect(DB::raw('COALESCE(so.bet_amount,0)              AS bet_amount'))
            ->addSelect(DB::raw('COALESCE(so.bet_charge,0)              AS bet_charge'))
            ->addSelect(DB::raw('COALESCE(so.bet_profit,0)              AS bet_profit'))
            ->addSelect(DB::raw('COALESCE(ur1.total_recharge_all,0)     AS total_recharge_all'))
            ->addSelect(DB::raw('COALESCE(ur2.total_recharge_actual,0)  AS total_recharge_actual'))
            ->addSelect(DB::raw('COALESCE(w1.total_withdraw_all,0)      AS total_withdraw_all'))
            ->addSelect(DB::raw('COALESCE(w2.total_withdraw_actual,0)   AS total_withdraw_actual'));

    }

}
