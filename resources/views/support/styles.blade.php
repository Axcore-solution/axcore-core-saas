{{-- uses the design tokens every Axcore app defines, so it follows light and dark themes --}}
<style>
  .sup-row{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:56px;padding:12px 0;border-bottom:1px solid var(--border);color:inherit}
  .sup-row:last-child{border-bottom:0}
  .sup-main{min-width:0;display:grid}
  .sup-main b{overflow-wrap:anywhere}
  .sup-main small,.sup-msg small{opacity:.7;font-size:12.5px}
  .sup-msg{border:1px solid var(--border);border-radius:var(--radius);padding:12px 14px;margin-bottom:10px;overflow-wrap:anywhere}
  .sup-msg.from-team{background:var(--hover);border-inline-start:3px solid var(--teal-500)}
  .sup-msg p{white-space:pre-wrap;margin-top:4px}
  .sup-faq{border-bottom:1px solid var(--border)}
  .sup-faq:last-child{border-bottom:0}
  .sup-faq summary{cursor:pointer;min-height:48px;padding:10px 0;display:flex;align-items:center;font-weight:600}
  .sup-faq p{padding:0 0 14px;opacity:.85}
  summary.btn{list-style:none;cursor:pointer;min-height:44px}
  summary.btn::-webkit-details-marker{display:none}
  #s-message,#s-reply{display:block;width:100%;min-height:110px;font-size:16px;margin-bottom:12px}
</style>
