<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Редослед у табели: надставка, па одмах испод ње њене подставке (мени, странице).
 *
 * Имена колона наводи граматика базе, јер их SQLite и MySQL пишу различито
 * ("order" и `order`). Са наводницима уписаним руком табела не ради на MySQL-у.
 */
class ParentFirstOrder
{
    /**
     * @param  array<int, string>  $then  колоне по којима се даље ређа (нпр. наслов)
     */
    public static function apply(Builder $query, array $then = []): Builder
    {
        $table = $query->getModel()->getTable();
        $grammar = $query->getQuery()->getGrammar();

        $column = fn (string $name): string => $grammar->wrap($table.'.'.$name);
        $parent = fn (string $name): string => $grammar->wrap('p').'.'.$grammar->wrap($name);

        $parentOrder = 'SELECT '.$parent('order').' FROM '.$grammar->wrapTable($table).' AS '.$grammar->wrap('p')
            .' WHERE '.$parent('id').' = '.$column('parent_id');

        $parts = [
            'COALESCE(('.$parentOrder.'), '.$column('order').')',
            'COALESCE('.$column('parent_id').', '.$column('id').')',
            $column('parent_id').' IS NOT NULL',
            $column('order'),
        ];

        foreach ($then as $name) {
            $parts[] = $column($name);
        }

        return $query->orderByRaw(implode(', ', $parts));
    }
}
