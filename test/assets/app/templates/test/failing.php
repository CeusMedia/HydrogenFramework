<?php
print( 'inner' );
throw new RuntimeException( 'Failed: <img src=x onerror="alert(1)">' );
