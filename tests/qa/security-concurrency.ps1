[CmdletBinding()]
param(
	[string] $BaseUrl = 'http://127.0.0.1:9401',
	[int] $Concurrency = 20
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

Add-Type -AssemblyName System.Net.Http

$BaseUrl = $BaseUrl.TrimEnd('/')
$ajaxUrl = $BaseUrl + '/wp-admin/admin-ajax.php'
$shopUrl = $BaseUrl + '/shop/'

function Copy-FormFields {
	param(
		[System.Collections.IDictionary] $Fields
	)

	$copy = [ordered] @{}
	foreach ( $entry in $Fields.GetEnumerator() ) {
		$copy[[string] $entry.Key] = [string] $entry.Value
	}

	return $copy
}

function New-FormContent {
	param(
		[System.Collections.IDictionary] $Fields
	)

	$pairs = New-Object 'System.Collections.Generic.List[System.Collections.Generic.KeyValuePair[string,string]]'
	foreach ( $entry in $Fields.GetEnumerator() ) {
		$pairs.Add(
			[System.Collections.Generic.KeyValuePair[string,string]]::new(
				[string] $entry.Key,
				[string] $entry.Value
			)
		)
	}

	return [System.Net.Http.FormUrlEncodedContent]::new($pairs)
}

function Read-Response {
	param(
		[System.Net.Http.HttpResponseMessage] $Response
	)

	$body = $Response.Content.ReadAsStringAsync().GetAwaiter().GetResult()
	$result = [pscustomobject] @{
		StatusCode = [int] $Response.StatusCode
		Body = $body
		SetCookie = $Response.Headers.Contains('Set-Cookie')
	}
	$Response.Dispose()

	return $result
}

function Invoke-FormPost {
	param(
		[System.Net.Http.HttpClient] $Client,
		[System.Collections.IDictionary] $Fields
	)

	$content = New-FormContent -Fields $Fields
	try {
		$response = $Client.PostAsync($script:ajaxUrl, $content).GetAwaiter().GetResult()
		return Read-Response -Response $response
	} finally {
		$content.Dispose()
	}
}

function Assert-Status {
	param(
		[string] $Name,
		[object] $Result,
		[int] $ExpectedStatus
	)

	if ( $Result.StatusCode -ne $ExpectedStatus ) {
		throw "$Name returned HTTP $($Result.StatusCode), expected $ExpectedStatus. Body: $($Result.Body)"
	}
}

if ( $Concurrency -lt 1 -or $Concurrency -gt 100 ) {
	throw 'Concurrency must be between 1 and 100.'
}

# The CLI's --login behavior may authenticate the page used to obtain the public
# descriptor. AJAX requests below use a separate client with cookies disabled,
# which exercises wp_ajax_nopriv_*.
$shopSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$shopResponse = Invoke-WebRequest -Uri $shopUrl -WebSession $shopSession -UseBasicParsing -TimeoutSec 90
$rootPattern = '<section class="aomark-wc-catalog[^"]*"[^>]*data-descriptor="([^"]+)"[^>]*data-signature="([a-f0-9]{64})"'
$rootMatches = [regex]::Matches(
	$shopResponse.Content,
	$rootPattern,
	[System.Text.RegularExpressions.RegexOptions]::Singleline
)

if ( $rootMatches.Count -lt 1 ) {
	throw "No signed Aomark catalog descriptor was found at $shopUrl."
}

$descriptor = [System.Net.WebUtility]::HtmlDecode($rootMatches[0].Groups[1].Value)
$signature = $rootMatches[0].Groups[2].Value
$descriptorBytes = [System.Text.Encoding]::UTF8.GetByteCount($descriptor)

if ( $descriptorBytes -lt 1 -or $descriptorBytes -gt 16384 ) {
	throw "Descriptor byte length $descriptorBytes is outside the public contract."
}

$handler = [System.Net.Http.HttpClientHandler]::new()
$handler.UseCookies = $false
$handler.AllowAutoRedirect = $false
$client = [System.Net.Http.HttpClient]::new($handler)
$client.Timeout = [TimeSpan]::FromSeconds(180)

$baseFields = [ordered] @{
	action = 'aomark_wc_catalog_query'
	descriptor = $descriptor
	signature = $signature
	page = '2'
	term_id = '0'
	search = ''
	orderby = 'menu_order'
}

try {
	$getResponse = $client.GetAsync($ajaxUrl + '?action=aomark_wc_catalog_query').GetAwaiter().GetResult()
	$getResult = Read-Response -Response $getResponse
	Assert-Status -Name 'Anonymous GET method guard' -Result $getResult -ExpectedStatus 405

	$positive = Invoke-FormPost -Client $client -Fields $baseFields
	Assert-Status -Name 'Signed anonymous POST' -Result $positive -ExpectedStatus 200
	$positiveJson = $positive.Body | ConvertFrom-Json
	if ( $positiveJson.success -ne $true -or [int] $positiveJson.data.state.page -ne 2 ) {
		throw 'Signed anonymous POST did not return the requested page.'
	}

	$badSignatureFields = Copy-FormFields $baseFields
	$badFirstNibble = if ( $signature[0] -eq '0' ) { '1' } else { '0' }
	$badSignatureFields.signature = $badFirstNibble + $signature.Substring(1)
	$badSignature = Invoke-FormPost -Client $client -Fields $badSignatureFields
	Assert-Status -Name 'Tampered signature' -Result $badSignature -ExpectedStatus 400

	$tamperedDescriptorFields = Copy-FormFields $baseFields
	$tamperedDescriptorFields.descriptor = $descriptor + ' '
	$tamperedDescriptor = Invoke-FormPost -Client $client -Fields $tamperedDescriptorFields
	Assert-Status -Name 'Tampered descriptor' -Result $tamperedDescriptor -ExpectedStatus 400

	$unexpectedFieldFields = Copy-FormFields $baseFields
	$unexpectedFieldFields.unexpected = '1'
	$unexpectedField = Invoke-FormPost -Client $client -Fields $unexpectedFieldFields
	Assert-Status -Name 'Unexpected POST field' -Result $unexpectedField -ExpectedStatus 400

	$oversizedDescriptorFields = Copy-FormFields $baseFields
	$oversizedDescriptorFields.descriptor = 'x' * 16897
	$oversizedDescriptorFields.signature = '0' * 64
	$oversizedDescriptor = Invoke-FormPost -Client $client -Fields $oversizedDescriptorFields
	Assert-Status -Name 'Oversized descriptor' -Result $oversizedDescriptor -ExpectedStatus 413

	$oversizedSearchFields = Copy-FormFields $baseFields
	$oversizedSearchFields.search = 'x' * 401
	$oversizedSearch = Invoke-FormPost -Client $client -Fields $oversizedSearchFields
	Assert-Status -Name 'Oversized search' -Result $oversizedSearch -ExpectedStatus 413

	$boundedPageFields = Copy-FormFields $baseFields
	$boundedPageFields.page = '9999999999'
	$boundedPage = Invoke-FormPost -Client $client -Fields $boundedPageFields
	Assert-Status -Name 'Bounded page state' -Result $boundedPage -ExpectedStatus 200
	$boundedPageJson = $boundedPage.Body | ConvertFrom-Json
	if ( $boundedPageJson.success -ne $true -or [int] $boundedPageJson.data.state.page -gt 1000 -or [int] $boundedPageJson.data.state.page -gt [int] $boundedPageJson.data.maxPages ) {
		throw 'Oversized page state was not clamped to the public/query bounds.'
	}

	$invalidSortFields = Copy-FormFields $baseFields
	$invalidSortFields.orderby = 'not-a-real-sort'
	$invalidSort = Invoke-FormPost -Client $client -Fields $invalidSortFields
	Assert-Status -Name 'Invalid sort fallback' -Result $invalidSort -ExpectedStatus 200
	$invalidSortJson = $invalidSort.Body | ConvertFrom-Json
	if ( $invalidSortJson.success -ne $true -or $invalidSortJson.data.state.orderby -ne 'menu_order' ) {
		throw 'Unknown sort value did not fall back to the allowlisted default.'
	}

	$sqlLikeSearchFields = Copy-FormFields $baseFields
	$sqlLikeSearchFields.search = "%' OR 1=1 --"
	$sqlLikeSearch = Invoke-FormPost -Client $client -Fields $sqlLikeSearchFields
	Assert-Status -Name 'SQL-like search text' -Result $sqlLikeSearch -ExpectedStatus 200
	$sqlLikeSearchJson = $sqlLikeSearch.Body | ConvertFrom-Json
	if ( $sqlLikeSearchJson.success -ne $true ) {
		throw 'SQL-like search text did not remain a normal bounded search state.'
	}

	$contents = @()
	$tasks = @()
	$stopwatch = [System.Diagnostics.Stopwatch]::StartNew()
	for ( $index = 0; $index -lt $Concurrency; $index++ ) {
		$content = New-FormContent -Fields $baseFields
		$contents += $content
		$tasks += $client.PostAsync($ajaxUrl, $content)
	}
	[System.Threading.Tasks.Task]::WaitAll([System.Threading.Tasks.Task[]] $tasks)
	$stopwatch.Stop()

	$concurrentResults = @()
	foreach ( $task in $tasks ) {
		$concurrentResults += Read-Response -Response $task.GetAwaiter().GetResult()
	}
	foreach ( $content in $contents ) {
		$content.Dispose()
	}

	$concurrentStatus200 = @($concurrentResults | Where-Object { $_.StatusCode -eq 200 }).Count
	$concurrentSuccess = 0
	foreach ( $result in $concurrentResults ) {
		if ( $result.StatusCode -ne 200 ) {
			continue
		}
		$json = $result.Body | ConvertFrom-Json
		if ( $json.success -eq $true -and [int] $json.data.state.page -eq 2 ) {
			$concurrentSuccess++
		}
	}

	if ( $concurrentStatus200 -ne $Concurrency -or $concurrentSuccess -ne $Concurrency ) {
		throw "Concurrent smoke failed: $concurrentStatus200/$Concurrency HTTP 200, $concurrentSuccess/$Concurrency successful payloads."
	}

	[pscustomobject] @{
		BaseUrl = $BaseUrl
		AjaxAuthentication = 'No request cookies; HttpClientHandler.UseCookies=false'
		CatalogRootsFound = $rootMatches.Count
		DescriptorBytes = $descriptorBytes
		MethodGuardStatus = $getResult.StatusCode
		PositiveStatus = $positive.StatusCode
		PositiveFoundPosts = [int] $positiveJson.data.foundPosts
		TamperedSignatureStatus = $badSignature.StatusCode
		TamperedDescriptorStatus = $tamperedDescriptor.StatusCode
		UnexpectedFieldStatus = $unexpectedField.StatusCode
		OversizedDescriptorStatus = $oversizedDescriptor.StatusCode
		OversizedSearchStatus = $oversizedSearch.StatusCode
		BoundedPage = [int] $boundedPageJson.data.state.page
		BoundedMaxPages = [int] $boundedPageJson.data.maxPages
		InvalidSortFallback = [string] $invalidSortJson.data.state.orderby
		SqlLikeSearchStatus = $sqlLikeSearch.StatusCode
		ResponseSetCookieObserved = [bool] ( $getResult.SetCookie -or $positive.SetCookie -or $badSignature.SetCookie -or $tamperedDescriptor.SetCookie -or $unexpectedField.SetCookie -or $oversizedDescriptor.SetCookie -or $oversizedSearch.SetCookie )
		Concurrency = [pscustomobject] @{
			Requested = $Concurrency
			Http200 = $concurrentStatus200
			SuccessfulPayloads = $concurrentSuccess
			ElapsedMilliseconds = $stopwatch.ElapsedMilliseconds
			Interpretation = 'Functional SQLite read-only smoke; not a performance benchmark or MySQL qualification.'
		}
	} | ConvertTo-Json -Depth 5
} finally {
	$client.Dispose()
	$handler.Dispose()
}
