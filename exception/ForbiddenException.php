<?php

namespace dashl\phpmvc\exception;

class ForbiddenException extends \Exception
{
    protected $code = 403;
    protected $message = 'You don\'t have the permission to access this page';
}