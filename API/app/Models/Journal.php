<?php

namespace App\Models;

use App\Traits\TracksUserActions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Journal extends Model
{
    use TracksUserActions, LogsActivity, SoftDeletes;

    protected $fillable = [
        'code',
        'account_code',
        'account_type_id',
        'debit',
        'credit',
        'balance',
        'description',
        'journal_date',
        'journal_type',
        'reference',
        'name',
        'class_id',
        'sub_class_id',
        'person_id',
        'customer_id',
        'accountant_id',
        'currency_id',
        'branch_id',
        'dual_code',
        'is_auto'
    ];

    protected $casts = [
        'debit' => 'float',
        'credit' => 'float',
        'balance' => 'float',
    ];

    protected static $recordEvents = ['created', 'updated', 'deleted'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->useLogName('journals')
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName)
    {
        $userName = auth()->user()->name_kh;
        $action = match ($eventName) {
            'created' => 'បង្កើត',
            'updated' => 'កែប្រែ',
            'deleted' => 'លុប',
            default => 'ធ្វើប្រតិបត្តិការលើ',
        };
        $activity->description = "{$userName} បាន{$action} ទិនានុប្បវត្តិ {$this->code} {$this->description} ចូល(" . number_format($this->debit) . ") ចេញ(" . number_format($this->credit) . ")";
    }

    #[Scope]
    public function whereBranch($query, string $branchId)
    {
        $query->when($branchId != "*", function ($query) use ($branchId) {
            return $query->where('journals.branch_id', $branchId);
        })
            ->when($branchId == "*" && Auth::user()->manage_branch == 2, function ($query) use ($branchId) {
                return $query->join("user_branches as ub", 'ub.branch_id', 'journals.branch_id')
                    ->where('ub.user_id', Auth::id());
            })
            ->when($branchId == "*" && Auth::user()->manage_branch == 4, function ($query) {
                return $query->whereNotIn('journals.branch_id', function ($subquery) {
                    $subquery->select('branch_id')
                        ->from('user_branches')
                        ->where('user_id', Auth::id());
                });
            });
    }

    #[Scope]
    public function filter($query, array $filters)
    {
        $query->when(!empty($filters['account_type_id']), function ($query) use ($filters) {
            return $query->whereHas('chartAccount', function ($q) use ($filters) {
                $q->where('account_type_id', $filters['account_type_id']);
            });
        })->when(!empty($filters['account_code']), function ($query) use ($filters) {
            return $query->whereHas('chartAccount', function ($q) use ($filters) {
                $q->where('code', $filters['account_code']);
            });
        })->when(!empty($filters['person_id']), function ($query) use ($filters) {
            return $query->where("person_id", $filters['person_id']);
        })->when(!empty($filters['start_date']) || !empty($filters['end_date']), function ($query) use ($filters) {
            $startDate = Carbon::parse($filters['start_date'])->format('Y-m-d');
            $endDate = Carbon::parse($filters['end_date'])->format('Y-m-d');
            if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
                return $query->whereBetween('journal_date', [$startDate, $endDate]);
            } elseif (!empty($filters['start_date'])) {
                return $query->whereDate('journal_date', '>=', $startDate);
            } elseif (!empty($filters['end_date'])) {
                return $query->whereDate('journal_date', '<=', $endDate);
            }
        })->when(!empty($filters['search']), function ($query) use ($filters) {
            return $query->where(function ($q) use ($filters) {
                $searchTerm = '%' . trim($filters['search']) . '%';
                return $q->where('description', 'like', $searchTerm)
                    ->orWhere('code', 'like', $searchTerm)
                    ->orWhere('balance', 'like', $searchTerm)
                    ->orWhere('reference', 'like', $searchTerm)
                    ->orWhereHas('chartAccount', function ($q) use ($searchTerm) {
                        $q->where('name_kh', 'like', $searchTerm)
                            ->orWhere('name_en', 'like', $searchTerm);
                    });
            });
        });
    }

    public function chartAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'account_code', 'code');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function accountant()
    {
        return $this->belongsTo(Accountant::class);
    }

    public function person()
    {
        return $this->belongsTo(Person::class, 'person_id', 'id');
    }

    public function journalClass()
    {
        return $this->belongsTo(JournalClass::class, 'class_id', 'id');
    }

    public function dualCode()
    {
        return $this->belongsTo(ChartAccount::class, 'dual_code', 'code');
    }
}
