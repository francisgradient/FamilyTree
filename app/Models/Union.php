<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Union extends Model
{
    protected $fillable = ['tree_id', 'status', 'marriage_date'];

    protected function casts(): array
    {
        return ['marriage_date' => 'date'];
    }

    public function tree(): BelongsTo
    {
        return $this->belongsTo(Tree::class);
    }

    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'union_partners')
            ->withPivot('position')->orderByPivot('position');
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'union_children')
            ->withPivot('position')->orderByPivot('position');
    }
}
