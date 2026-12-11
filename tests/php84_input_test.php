<?php
if (PHP_SAPI !== 'cli') { exit; }
define('e107_INIT', true);
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) { if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l); return true; });
require dirname(__DIR__).'/survey_compat.php';
function same($a,$b) { if ($a!==$b) throw new RuntimeException(var_export([$a,$b],true)); }
same(survey_legacy_array(null), []);
same(survey_legacy_array('broken'), []);
same(survey_legacy_array(serialize(['yes','no'])), ['yes','no']);
same(survey_answer_value(null), '');
same(survey_answer_value(['bad']), '');
same(survey_answer_value('0'), '0');
same(survey_answer_value(null,true), []);
same(survey_answer_value('bad',true), []);
same(survey_answer_value(['yes', ['nested'], '', ' ', '0'],true), ['yes','0']);
echo "Survey legacy input normalization OK\n";
