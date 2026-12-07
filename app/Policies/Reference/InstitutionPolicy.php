<?php

namespace App\Policies\Reference;

class InstitutionPolicy extends ReferencePolicy
{
    protected function subject(): string
    {
        return 'Institution';
    }
}
