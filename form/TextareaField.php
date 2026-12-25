<?php

namespace dashl\phpmvc\form;

use dashl\phpmvc\form\BaseField;

class TextareaField extends BaseField
{

    public function renderInput(): string
    {
        return sprintf(
            '<textarea name="%s" id="%s" class="form-control %s" rows="%s">%s</textarea>',
            $this->attribute,
            $this->attribute,
            $this->model->hasError($this->attribute) ? 'is-invalid' : '',
            3,
            $this->model->{$this->attribute}
        );
    }
}