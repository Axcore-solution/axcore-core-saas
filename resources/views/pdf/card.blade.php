<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
@include('core-saas::pdf.partials.fonts')
@page{margin:0}
html,body{margin:0;padding:0}
@include('core-saas::cards.styles')
.axc-card{height:53.8mm;page-break-after:always}
.axc-card.last{page-break-after:auto}
</style>
</head>
<body>
@include('core-saas::cards.front')
@include('core-saas::cards.back', ['last' => true])
</body>
</html>
