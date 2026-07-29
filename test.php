<?php

$hash = password_hash('admin123@', PASSWORD_DEFAULT);
echo "$hash" . "\n";

if(password_verify('admin123@', $hash)) {
    echo "password correct";
}else{
    echo "password incorrect";
}

?>