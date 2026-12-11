<?php
require_once __DIR__."/survey_compat.php";
require_once(e_HANDLER."form_handler.php");
e107::plugLan('survey', e_LANGUAGE.'_front');

class myform extends form
{
	function form_select($form_name, $form_options, $form_value)
	{
		$ret = "\n<select name='".$form_name."' class='form-control' >";
		foreach($form_options as $o)
		{
			$sel = ($o == $form_value) ? " SELECTED" : "";
			$ret .= "\n<option    {$sel}>{$o}</selected>";
		}
		$ret .= "\n</select>";
		return $ret;
	}
}

function show_form_question($field)
{
	global $sql, $ns, $tell_required,$_res,$survey_class,$error_text;
	if (!is_array($field)) { return ''; }
	$ret = '';
	$fn = $field['field_number'];
	if($field['field_req'])
	{
		$ret.="* ";
	}
	$ret .= $field['field_text'];
	if(!empty($tell_required[$fn])){$ret .= "<br /><div style='color:red;'>".LAN_SUR3."</div>";}
	if(!empty($error_text[$fn])){$ret .= "<br /><div style='color:red;'>{$error_text[$fn]}</div>";}
	return $ret;
}

function show_form_field($field)
{
	global $sql, $ns, $tp, $tell_required,$_res,$survey_class,$style, $translated_strings;

	if (!is_array($field)) { return ''; }
	$ret = '';
	$frm = new myform;
	$fn = $field['field_number'];
	$answer = survey_answer_value($_res[$fn] ?? null);
	$choices = (string) ($field['field_choices'] ?? '');
	switch($field['field_type'])
	{
		case 1:  // text
			list($size, $maxlength) = array_pad(explode("~", $choices, 2), 2, 0);
			$ret .= $frm->form_text("results[".$fn."]", $size, $answer, $maxlength);
			break;
			
		case 2: // textarea
			list($cols, $rows) = array_pad(explode("~", $choices, 2), 2, 0);  
      $ret .= e107::getForm()->textarea("results[".$fn."]", $answer, $cols, $rows);
			//$ret .= $frm->form_textarea("results[".$fn."]", $cols, $rows, $answer);    
			break;

		case 3:  //checkbox
			$options = explode("~", $choices);
			$checked_vals = survey_legacy_array($answer);
			foreach($checked_vals as $k => $v)
			{
				if (is_string($v)) { $checked_vals[$k] = trim($v); } else { unset($checked_vals[$k]); }
			}
			if(deftrue('BOOTSTRAP')) { $ret .='<div class="checkbox">';} 
			foreach($options as $o)
			{
				$o = $tp->simpleParse($o, $translated_strings);
				$ch = (in_array(trim($o), $checked_vals)) ? 1 : 0;
 
				if(deftrue('BOOTSTRAP')) { $ret .='<label>';	}  
				//<input type="checkbox"><span class="checkbox-material"><span class="check"></span></span> 
				$ret .=  $frm->form_checkbox("results[".$fn."][]", $o, $ch)."&nbsp;".$o." ";
				if(deftrue('BOOTSTRAP')) { $ret .='</label></br>';	}
			}
			if(deftrue('BOOTSTRAP')) { $ret .='</div>';	}
			break;

		case 4:  //radio
			$options = explode("~", $choices);  
			if(deftrue('BOOTSTRAP')) { $ret .='<div class="radio">';}  
			foreach($options as $o)
			{
			  $o = $tp->simpleParse($o, $translated_strings);   
				$o1 = $tp->toHTML($o, false, 'TITLE');
			  $o1 = $tp->replaceConstants($o1);
			  $o = $tp->toText($o, false, 'TITLE');
				$ch = ($answer == $o) ? 1 : 0;
				if(deftrue('BOOTSTRAP')) { $ret .='<label>';	}  
				$ret .= e107::getForm()->radio("results[".$fn."]", $o, $ch);				
				$ret .= $o1;  
				if(deftrue('BOOTSTRAP')) { $ret .='</label>';	}
				$ret .= "<br />";
			}
			if(deftrue('BOOTSTRAP')) { $ret .='</div>';	}
			break;
		case 13:  //inline radio
			$options = explode("~", $choices);  
			if(deftrue('BOOTSTRAP')) { $ret .='<div class="radio">';} 
			foreach($options as $o)
			{
			  $o = $tp->simpleParse($o, $translated_strings);
				$o1 = $tp->toHTML($o, false, 'TITLE');
			  $o1 = $tp->replaceConstants($o1);
			  $o = $tp->toText($o, false, 'TITLE');
				$ch = ($answer == $o) ? 1 : 0;
				if(deftrue('BOOTSTRAP')) { $ret .='<label>';	}   
			  //	$ret .= e107::getForm()->radio("results[".$fn."]", $o, $ch)."&nbsp;".$o1."<br />";
        $ret .= e107::getForm()->radio("results[".$fn."]", $o, $ch)  ;
        $ret .= "&nbsp;".$o1; 
        if(deftrue('BOOTSTRAP')) { $ret .='</label>';	}
			}
			if(deftrue('BOOTSTRAP')) { $ret .='</div>';	}		
			break;  

		case 5:  //dropdown
			$options = explode("~", $choices); 
			$o = array();
			$o[0] = "---";
			foreach($options as $x)
			{
				$o[] = trim((string) $tp->simpleParse($x, $translated_strings));
			}
			$ret .= $frm->form_select("results[".$fn."]", $o, $answer);
			break;

		case 6:  //separator
			$options = explode("~", $choices);
			if($options[0] == "menu")
			{
				$oldstyle = $style;
				if(!empty($options[1])){ $style = $options[1]; }
				ob_end_flush();
				ob_start();
				$ns->tablerender($tp->toHTML($field['field_text']), "");
				$ret .= ob_get_contents();
				ob_end_clean();
				$style = $oldstyle;
			}
			else
			{
				$ret .= $tp->toHTML($field['field_text']);
			}
			break;

		case 7:  //date
			if($field['field_choices'] == "dmy")
			{
				$fmt = "d/m/Y";
				$calfmt = "dd/mm/y";
				$calmsg = "dd/mm/yyyy";
			}
			else
			{
					$fmt = "m/d/Y";
					$calfmt = "mm/dd/y";
					$calmsg = "mm/dd/yyyy";
			}
			$xdate = htmlspecialchars($answer, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
			$ret .= "
			<input class='tbox' type='text' name='results[".$fn."]' id='date_".$fn."' value='".$xdate."' />
			<input class='tbox' type='button' name='reset' value=' ... ' id='trigger_".$fn."' /> ".$calmsg."
			<script type='text/javascript'>
				Calendar.setup({
				inputField     :    'date_".$fn."',
				ifFormat       :    '".$calfmt."',
				button         :    'trigger_".$fn."',
				singleClick    :    true
				});
			</script>
			";
			break;

		case 8:  //name
			list($size, $maxlength) = array_pad(explode("~", $choices, 2), 2, 0);
			if($survey_class)
			{
				$ret .= $frm->form_hidden("results[".$fn."]", USERNAME).USERNAME;
			}
			else
			{
				$ret .= $frm->form_text("results[".$fn."]", $size, $answer, $maxlength);
			}
			break;

		case 10:  //email
			list($size, $maxlength) = array_pad(explode("~", $choices, 2), 2, 0);
			$ret .= $frm->form_text("results[".$fn."]", $size, $answer, $maxlength);
			break;

		case 11:  // number

		case 12:	 //emailto
			list($size, $maxlength) = array_pad(explode("~", $choices, 2), 2, 0);
			$ret .= $frm->form_text("results[".$fn."]", $size, $answer, $maxlength);
			break;
			
		case 14:	 //raty
      $options = explode("~", $choices); 
      $key = array_search($answer, $options, true);			
			$key = $key === false ? 0 : $key + 1; // double check, raty starts with 1, not zero			       
		  $result = "results[".$fn."]";
			$hint =    $field['field_choices'];
			$id = $fn;
	    $path = e_JS_ABS."rate/img/";                                                        
			$ret .=  "<div class='e-survey'  id='survey-{$id}' data-score='{$result}' ></div>";
		  $js = "			 
			 var hint = '{$hint}';
	     var hintArray	= hint.split(',');
	     
	     var score 		= $(this).attr('data-score');
			 $('#survey-{$id}').raty({ 
			 
			 starType: 'img', 
			 width: '500px', 
			 path: '{$path}',
			 hints		: hintArray,
			 scoreName: '{$result}',
			 score: '{$key}',
			 });";
			 
		  $ret .= "<script>".$js."</script>"; 
			break;			
	}
	return $ret;
}

?>