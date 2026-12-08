{{-- uses the design tokens every Axcore app defines, so it follows light and dark themes --}}
<style>
  .sup-row{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:56px;padding:12px 0;border-bottom:1px solid var(--border);color:inherit}
  .sup-row:last-child{border-bottom:0}
  .sup-main{min-width:0;display:grid}
  .sup-main b{overflow-wrap:anywhere}
  .sup-main small,.sup-msg small{opacity:.7;font-size:12.5px}
  .sup-convo{overflow:hidden}
  .sup-thread{display:flex;flex-direction:column;gap:14px;padding:18px}
  .sup-compose{border-top:1px solid var(--border);padding:16px 18px}
  .sup-line{display:flex;align-items:flex-end;gap:10px;max-width:84%;align-self:flex-end;flex-direction:row-reverse}
  .sup-line.from-team{align-self:flex-start;flex-direction:row}
  .sup-line.is-new{animation:sup-in .35s ease-out}
  @keyframes sup-in{from{opacity:0;transform:translateY(10px)}}
  .sup-avatar{flex:none;width:32px;height:32px;border-radius:10px;display:grid;place-items:center;font-weight:700;font-size:13px;border:1px solid var(--border);background:var(--hover)}
  .sup-line.from-team .sup-avatar{background:var(--teal-500);border-color:var(--teal-500);color:#fff}
  .sup-msg{min-width:0;border:1px solid var(--border);border-radius:16px 16px 4px 16px;padding:10px 14px;overflow-wrap:anywhere}
  .sup-msg.from-team{background:var(--hover);border-radius:16px 16px 16px 4px}
  @media (max-width:640px){.sup-line{max-width:96%}.sup-thread{padding:14px}.sup-compose{padding:14px}}
  @media (prefers-reduced-motion:reduce){.sup-line.is-new{animation:none}}
  .sup-msg p{white-space:pre-wrap;margin-top:4px}
  .sup-faq{border-bottom:1px solid var(--border)}
  .sup-faq:last-child{border-bottom:0}
  .sup-faq summary{cursor:pointer;min-height:48px;padding:10px 0;display:flex;align-items:center;font-weight:600}
  .sup-faq p{padding:0 0 14px;opacity:.85}
  summary.btn{list-style:none;cursor:pointer;min-height:44px}
  summary.btn::-webkit-details-marker{display:none}
  #s-message,#s-reply{display:block;width:100%;min-height:110px;font-size:16px;margin-bottom:12px}
</style>
