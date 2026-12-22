<?php

namespace MStaack\LaravelPostgis\Eloquent;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

class Builder extends EloquentBuilder
{
    public function update(array $values)
    {
        return parent::update($this->model->convertGeometries($values));
    }

    public function upsert(array $values, $uniqueBy, $update = null)
    {
        if (! is_array(reset($values))) {
            $values = [$values];
        }

        $values = array_map(fn (array $row) => $this->model->convertGeometries($row), $values);

        return parent::upsert($values, $uniqueBy, is_array($update) ? $this->model->convertGeometries($update) : $update);
    }
}
