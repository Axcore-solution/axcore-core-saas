@include('core-saas::pdf.partials.fonts')
@page{margin:20mm 16mm 24mm 16mm}
html,body{margin:0;padding:0}
body{font-family:'Poppins','DejaVu Sans',sans-serif;color:#10142a;font-size:8.4pt;line-height:1.45}
table{border-collapse:collapse;width:100%}
td,th{vertical-align:top}
.accent-bar{position:fixed;top:-20mm;left:-16mm;right:-16mm;height:3.2mm;background:{{ $primary }}}
.accent-bar .tip{position:absolute;right:0;top:0;width:58mm;height:3.2mm;background:{{ $accent }}}
.doc-footer{position:fixed;bottom:-13mm;left:0;right:0;height:5mm;border-top:.25mm solid #e3e5ee;padding-top:1.6mm;font-size:6.6pt;color:#8a90a6}
.doc-footer b{color:#5b637a;font-weight:600}
.muted{color:#5b637a}
.faint{color:#8a90a6}
.lbl{font-size:6.4pt;font-weight:600;letter-spacing:.3mm;text-transform:uppercase;color:#8a90a6}
.head-org{font-size:11.5pt;font-weight:600;margin-top:2.2mm;color:#10142a}
.head-meta{font-size:7.6pt;color:#5b637a;margin-top:.6mm;line-height:1.5}
.doc-title{font-size:21pt;font-weight:700;letter-spacing:.2mm;color:{{ $primary }};line-height:1.1}
.doc-sub{font-size:7.8pt;color:#5b637a;margin-top:1.2mm;line-height:1.5}
.mono{display:inline-block;width:13mm;height:13mm;line-height:13mm;text-align:center;border-radius:3mm;background:{{ $primary }};color:#fff;font-size:12pt;font-weight:700}
.pill{display:inline-block;padding:.7mm 3mm;border-radius:3mm;font-size:7pt;font-weight:600;letter-spacing:.2mm}
.pill-ok{background:#d7f7ef;color:#0f766e}
.pill-warn{background:#fdf0d5;color:#92400e}
.pill-bad{background:#fde2e2;color:#b42323}
.panel{background:#f6f7fb;border:.25mm solid #eceef5;border-radius:2.2mm;padding:3.6mm 4.4mm}
.grid th{background:{{ $tint }};color:#2b3147;font-size:6.6pt;font-weight:600;letter-spacing:.25mm;text-transform:uppercase;text-align:left;padding:2.3mm 2.6mm;border-bottom:.3mm solid {{ $primary }}}
.grid td{padding:2.1mm 2.6mm;border-bottom:.2mm solid #eceef5;font-size:8pt}
.grid tr.odd td{background:#fafbfd}
.grid .r{text-align:right}
.grid .c{text-align:center}
.grid .empty{color:#8a90a6;text-align:center;padding:6mm}
.section-title{font-size:10pt;font-weight:600;margin:7mm 0 2.4mm;color:#10142a}
.chips td{padding:0 2mm 0 0}
.chip{background:#f6f7fb;border:.25mm solid #eceef5;border-radius:2mm;padding:2.6mm 3.4mm}
.chip .v{font-size:12pt;font-weight:600;color:#10142a;margin-top:.6mm}
