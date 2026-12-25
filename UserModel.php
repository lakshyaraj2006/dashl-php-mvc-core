<?php

namespace dashl\phpmvc;

use dashl\phpmvc\db\DbModel;

abstract class UserModel extends DbModel
{
    abstract public function getDisplayName(): string;
}