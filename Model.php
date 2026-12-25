<?php

namespace dashl\phpmvc;

use dashl\phpmvc\enums\ValidationRules;

abstract class Model
{
    public function loadData(mixed $data)
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    abstract public function rules(): array;

    public function labels(): array {
        return [];
    }

    public function getLabel(string $attribute)
    {
        return $this->labels()[$attribute] ?? $attribute;
    }

    public array $errors = [];

    public function validate(): bool
    {
        foreach ($this->rules() as $attribute => $rules) {
            $value = $this->{$attribute};

            foreach ($rules as $rule) {
                $ruleName = $rule;

                if (!is_string($ruleName) && !$ruleName instanceof ValidationRules) {
                    $ruleName = $rule[0];
                }

                if ($ruleName === ValidationRules::REQUIRED && !$value) {
                    $this->addErrorForRule($attribute, ValidationRules::REQUIRED, [
                        "field" => $this->getLabel($attribute)
                    ]);
                }

                if ($ruleName === ValidationRules::EMAIL && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addErrorForRule($attribute, ValidationRules::EMAIL, [
                        "field" => $this->getLabel($attribute)
                    ]);
                }

                if ($ruleName === ValidationRules::MIN && strlen($value) < $rule['min']) {
                    $rule['min'] = $this->getLabel($ruleName);
                    $this->addErrorForRule($attribute, ValidationRules::MIN, $rule);
                }

                if ($ruleName === ValidationRules::MAX && strlen($value) > $rule['max']) {
                    $rule['max'] = $this->getLabel($ruleName);
                    $this->addErrorForRule($attribute, ValidationRules::MAX, $rule);
                }

                if ($ruleName === ValidationRules::MATCH && $value !== $this->{$rule['match']}) {
                    $rule['match'] = $this->getLabel($ruleName);
                    $this->addErrorForRule($attribute, ValidationRules::MATCH, $rule);
                }

                if ($ruleName === ValidationRules::UNIQUE) {
                    $className = $rule['class'];
                    $uniqueAttr = $rule['attribute'] ?? $attribute;
                    $tableName = $className::tableName();

                    $statement = Application::$app->db->prepare("SELECT * FROM $tableName WHERE $uniqueAttr=:attr");
                    $statement->bindValue(":attr", $value);
                    $statement->execute();

                    $record = $statement->fetchObject();

                    if ($record) {
                        $this->addErrorForRule($attribute, ValidationRules::UNIQUE, [
                            "field" => $this->getLabel($attribute)
                        ]);
                    }
                }
            }
        }

        return empty($this->errors);
    }

    private function addErrorForRule(string $attribute, ValidationRules $rule, array $params = []): void
    {
        $message = $this->errorMessages()[$rule->value] ?? '';

        foreach ($params as $key => $value) {
            if ($value instanceof \BackedEnum) $value = $value->value;

            if (is_int($key)) continue;

            $message = str_replace("{{$key}}", (string) $value, $message);
        }

        $this->errors[$attribute][] = $message;
    }

    public function addError(string $attribute, string $message): void
    {
        $this->errors[$attribute][] = $message;
    }

    public function errorMessages(): array
    {
        return [
            ValidationRules::REQUIRED->value => '{field} is required',
            ValidationRules::EMAIL->value => '{field} must be a valid email address',
            ValidationRules::MIN->value => 'Min length of {field} must be {min}',
            ValidationRules::MAX->value => 'Max length of {field} must be {max}',
            ValidationRules::MATCH->value => '{field} must be same as {match}',
            ValidationRules::UNIQUE->value => '{field} is already taken',
        ];
    }

    public function hasError(string $attribute): bool
    {
        return isset($this->errors[$attribute]);
    }

    public function getFirstError(string $attribute)
    {
        return $this->errors[$attribute][0] ?? false;
    }
}