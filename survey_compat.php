<?php
if (!defined('e107_INIT')) { exit; }

/** Decode legacy serialized arrays without instantiating PHP objects. */
function survey_legacy_array($value)
{
    if (is_array($value)) { return $value; }
    if (!is_string($value) || $value === '') { return array(); }
    $decoded = @unserialize($value, array('allowed_classes' => false));
    return is_array($decoded) ? $decoded : array();
}

/** Normalize the shape of an answer before trim/count/implode/string functions. */
function survey_answer_value($value, $multiple = false)
{
    if ($multiple) {
        if (!is_array($value)) { return array(); }
        $out = array();
        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') { $out[] = $item; }
        }
        return $out;
    }
    return is_string($value) ? $value : '';
}
