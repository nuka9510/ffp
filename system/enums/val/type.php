<?php
  namespace FFP\Enums\Val;

  enum Type {
    case STRING;
    case INT;
    case FLOAT;
    case BOOL;

    public function setType(mixed $var): mixed {
      if ($this->____chkType($var)) {
        return match ($this) {
          Type::FLOAT => floatval($var),
          default => $var,
        };
      }

      if (is_string($var)) {
        return match ($this) {
          Type::STRING => $var,
          Type::INT => filter_var($var, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
          Type::FLOAT => filter_var($var, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE),
          Type::BOOL => (trim($var) !== '') ? filter_var($var, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) : null,
        };
      } else { return null; }
    }

    private function ____chkType(mixed $var): bool {
      return match ($this) {
        Type::STRING => is_string($var),
        Type::INT => is_int($var),
        Type::FLOAT => is_int($var) ||
                        is_float($var),
        Type::BOOL => is_bool($var),
      };
    }
  }
?>