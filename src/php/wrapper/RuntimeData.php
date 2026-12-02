<?php

namespace OCA\LehrerZimmerOnline;

class RuntimeData {
    
    private $data;
    
    public function __construct()
    {
        $this->data=array();
    }
    
    public function get($key)
    {
        if (isset($this->data[$key])) return $this->data[$key];
        return null;
    }
    
    public function set($key,$value)
    {
        $this->data[$key]=$value;
    }
    
    public function getData()
    {
        return $this->data;
    }
    
}