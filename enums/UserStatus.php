<?php

namespace dashl\phpmvc\enums;

enum UserStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;
    case DELETED = 2;
}

?>