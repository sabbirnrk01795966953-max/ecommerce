@extends('layouts.admin')
@section('title', 'OMS Catalog API')
@section('page_title', 'OMS Catalog API')
@section('content')
<style>
.oms-catalog-wrap{display:grid;gap:20px;max-width:1120px}
.oms-catalog-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;box-shadow:0 2px 12px #10243b08}
.oms-catalog-panel h2{margin:0 0 7px;font-size:21px}
.oms-catalog-panel p{color:#64748b;margin:4px 0 15px}
.oms-catalog-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.oms-catalog-grid label{display:grid;gap:7px;font-weight:600;font-size:13px}
.oms-catalog-grid input,.oms-catalog-grid select{padding:11px;border:1px solid #cbd5e1;border-radius:8px;width:100%;box-sizing:border-box}
.oms-catalog-grid .full{grid-column:1/-1}
.oms-token-row{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
.oms-token-row input{max-width:550px;min-width:170px;flex:1;padding:12px;border:1px solid #cbd5e1;border-radius:8px}
.oms-btn{padding:10px 16px;border-radius:8px;border:1px solid #d4e0eb;cursor:pointer;background:#f8fafc;color:#102a42;font-weight:600}
.oms-btn.primary{background:#008a52;color:#fff;border-color:#008a52}
.oms-btn.warn{color:#bd2323}
.oms-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:15px}
.oms-code{font-family:monospace;background:#f1f5f9;border-radius:6px;padding:7px 10px;overflow-wrap:anywhere}
.oms-endpoints{display:grid;gap:8px}
.oms-logs{overflow:auto;max-height:380px}
.oms-logs table{width:100%;border-collapse:collapse;font-size:13px;text-align:left}
.oms-logs th,.oms-logs td{padding:9px 10px;border-bottom:1px solid #e2e8f0}
.oms-positive{color:#007d51}.oms-negative{color:#c33}
@media(max-width:750px){.oms-catalog-grid{grid-template-columns:1fr}.oms-catalog-panel{padding:15px}}
</style>
<div class="oms-catalog-wrap">
<section class="oms-catalog-panel">
<h2>OMS Catalog API</h2>
<p>Inbound catalog synchronization. Separate from your existing outgoing OMS orders integration.</p>
<div class="oms-catalog-grid">
<div><b>Connection status</b><p>{{ $settings['connection'] }}</p></div>
<div><b>Last successful synchronization</b><p>{{ $settings['last_sync'] ?: 'Not yet synchronized' }}</p></div>
<div><b>Catalog API authentication</b><p>{{ $token !== '' ? 'Token configured' : 'No token configured' }}</p></div>
<div><b>Catalog structure</b><p>{{ $settings['mode'] }}</p></div>
</div>
</section>
<section class="oms-catalog-panel">
<h2>Configuration</h2>
<form method="post" action="{{ route('admin.oms-catalog.update') }}">
@csrf @method('PUT')
<div class="oms-catalog-grid">
<label class="full"><span><input type="checkbox" name="enabled" value="1" @checked($settings['enabled']) style="width:auto"> Enable Catalog API</span></label>
<label>Website Base URL<input type="url" name="base_url" required value="{{ old('base_url',$settings['base_url']) }}"></label>
<label>Catalog Structure<select name="mode"><option value="SUBCATEGORY" @selected($settings['mode']==='SUBCATEGORY')>SUBCATEGORY (default)</option><option value="COLLECTION" @selected($settings['mode']==='COLLECTION')>COLLECTION</option></select></label>
<label>Rate limit (requests per minute/IP)<input type="number" name="rate_limit" min="10" max="1200" required value="{{ $settings['rate_limit'] }}"></label>
<label>Approved media hostnames (comma-separated)<input type="text" name="media_hosts" value="{{ $settings['media_hosts'] }}" placeholder="media.example.com,s3.example.com"></label>
</div>
<div class="oms-actions"><button class="oms-btn primary" type="submit">Save Catalog Settings</button></div>
</form>
</section>
<section class="oms-catalog-panel">
<h2>Catalog API Token</h2>
<p>Encrypted at rest. Never send this token through frontend tracking, the storefront, or support messages. Existing OMS_CATALOG_TOKEN is supported until a database token is generated.</p>
<div class="oms-token-row">
<input id="omsCatalogToken" type="password" autocomplete="off" readonly value="{{ $token }}" aria-label="Catalog API Token">
<button type="button" class="oms-btn" id="omsToggleToken">Show</button>
<button type="button" class="oms-btn" id="omsCopyToken" @disabled($token === '')>Copy Token</button>
</div>
<div class="oms-actions">
<form method="post" action="{{ route('admin.oms-catalog.token') }}">@csrf<input type="hidden" name="action" value="generate"><button class="oms-btn primary" type="submit" @disabled($token !== '')>Generate Token</button></form>
<form method="post" action="{{ route('admin.oms-catalog.token') }}" onsubmit="return confirm('Existing OMS connection will stop until its token is updated. Regenerate?')">@csrf<input type="hidden" name="action" value="regenerate"><button class="oms-btn" type="submit">Regenerate Token</button></form>
<form method="post" action="{{ route('admin.oms-catalog.token') }}" onsubmit="return confirm('Revoke token and disable Catalog API?')">@csrf<input type="hidden" name="action" value="revoke"><button class="oms-btn warn" type="submit">Revoke Token</button></form>
<form method="post" action="{{ route('admin.oms-catalog.test') }}">@csrf<button class="oms-btn" type="submit">Test Connection</button></form>
</div>
</section>
<section class="oms-catalog-panel">
<h2>API endpoints</h2><p>Use header <code class="oms-code">X-OMS-Token: &lt;your-token&gt;</code> on every endpoint.</p>
<div class="oms-endpoints">
@foreach(['GET /api/oms/v1/ping','GET /api/oms/v1/taxonomy','POST /api/oms/v1/taxonomy','GET /api/oms/v1/products','GET /api/oms/v1/products/{sku}','PUT /api/oms/v1/products/{sku}','PATCH /api/oms/v1/products/{sku}/stock','POST /api/oms/v1/products/{sku}/unpublish'] as $endpoint)
<div class="oms-code">{{ $endpoint }}</div>
@endforeach
</div>
</section>
<section class="oms-catalog-panel">
<h2>Synchronization logs</h2><p>Last 50 requests. Request bodies, tokens and signed media URLs are never logged.</p>
<div class="oms-logs"><table><thead><tr><th>Time</th><th>Action</th><th>SKU</th><th>Status</th><th>Result</th></tr></thead><tbody>
@forelse($logs as $log)
<tr><td>{{ $log->created_at }}</td><td>{{ $log->action }}</td><td>{{ $log->sku ?: '—' }}</td><td>{{ $log->http_status }}</td><td class="{{ $log->success ? 'oms-positive' : 'oms-negative' }}">{{ $log->message }}</td></tr>
@empty<tr><td colspan="5">No synchronization logs yet.</td></tr>@endforelse
</tbody></table></div>
</section>
</div>
<script>
document.getElementById('omsToggleToken')?.addEventListener('click', function () {
 const input=document.getElementById('omsCatalogToken');
 input.type=input.type==='password'?'text':'password';
 this.textContent=input.type==='text'?'Hide':'Show';
});
document.getElementById('omsCopyToken')?.addEventListener('click', async function () {
 const input=document.getElementById('omsCatalogToken');
 if (!input.value) return;
 try {await navigator.clipboard.writeText(input.value);this.textContent='Copied';}
 catch(e){input.type='text';input.select();document.execCommand('copy');this.textContent='Copied';}
});
</script>
@endsection
