<?php
$products = ["Laptop","Phone","Tablet"];
$search = $_POST['search'];

foreach($products as $p){
    if(stripos($p,$search)!==false){
        echo $p."<br>";
    }
}
?>