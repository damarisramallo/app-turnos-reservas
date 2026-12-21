<?php

namespace App\Actions\Tenancy\Concerns;

use App\Actions\Tenancy\Data\StatusChangeResult;
use App\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\Model;

trait TransitionsActiveStatus
{
    protected function transition(Model $entity, ActiveStatus $target): StatusChangeResult
    {
        if ($entity->status === $target) {
            return new StatusChangeResult(false, $target);
        }

        $entity->status = $target;
        $entity->save();

        return new StatusChangeResult(true, $target);
    }
}
