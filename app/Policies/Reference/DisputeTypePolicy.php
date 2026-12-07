<?php

namespace App\Policies\Reference;

class DisputeTypePolicy extends ReferencePolicy
{
    protected function subject(): string
    {
        return 'DisputeType';
    }
}
