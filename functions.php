<?php
function renderStars($rating) {
    $output = '';
    for ($i = 1; $i <= 5; $i++) {
        $output .= ($i <= round($rating)) ? '★' : '☆';
    }
    return $output;
}
?>
