<?php

$hash = '$2y$10$b2auO2LSHPB98r08jc7jnOJDdYzW9NjpmoqZvqIeGFsneMoFmIgwq';

var_dump(password_verify('admin123', $hash));