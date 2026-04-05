<?php

spl_autoload_register(function($class){

    // define prefix for the namespace
    $prefix = "App\\";

    // define the directory
    $dir = __DIR__. "/src/";

    // get length
    $len = strlen($prefix);

    // strncmp (compare two stings)
    if(strncmp($prefix, $class, $len) !== 0){
        return;
    }

    // remove the App part from the clsss to ge the file
    $relative_class = substr($class, $len);

    $file = $dir.str_replace("\\", "/", $relative_class).".php";

    // checking if file exists and require
    if(file_exists($file))
        {
            require $file;
        }
});

$obj = new App\Core\Database();

var_dump($obj);