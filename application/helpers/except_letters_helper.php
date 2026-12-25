<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

function except_letters($string)
{
    $onlyLetters = preg_replace('/[^\p{L}\s]/u', '', $string);
    $onlyLetters = preg_replace('/([\s])\1+/', ' ', $onlyLetters);
    $onlyLetters = preg_replace('/\s/', '_', trim($onlyLetters));
    return $onlyLetters;
}
