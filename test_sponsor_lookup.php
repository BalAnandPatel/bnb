<!doctype html>
<html>
<head>
  <meta charset="utf-8"/>
  <title>Test Sponsor Lookup</title>
  <style>
    body { font-family: Arial; padding: 20px; }
    input { padding:8px; width:300px; margin-bottom:8px; }
    .txtred { color: #FF3300; }
    .txtgrn { color: #006600; }
  </style>
</head>
<body>
  <h2>Test Sponsor Lookup (debounced)</h2>
  <label>Sponsor ID: <input id="fldvSpUId" type="text" /></label><br/>
  <label>Sponsor Name: <input id="fldvSPName" type="text" readonly /></label><br/>
  <div id="SponsrErrMsg"></div>

  <p>
    <strong>Behavior to expect</strong>: when you type into Sponsor ID,
    the code waits ~450ms of inactivity, then sends one GET to <code>get_sponsor.php?sponsor_id=...</code>.
    If that endpoint doesn't exist, the page will use a simulated response so you can see UI changes.
  </p>

  <script>
  // Very small jQuery-lite helper so this runs without jQuery
  function $(sel){ return document.querySelector(sel); }
  function on(el, ev, fn){ (el || document).addEventListener(ev, fn); }

  // debounce
  function debounce(fn, delay){
    let t;
    return function(){
      const ctx = this, args = arguments;
      clearTimeout(t);
      t = setTimeout(function(){ fn.apply(ctx, args); }, delay);
    };
  }

  // mock server: if real endpoint unavailable, this returns fake responses.
  function mockFetchSponsor(spid){
    return new Promise((resolve) => {
      // small simulated delay
      setTimeout(() => {
        // fake dataset
        const db = {
          'SP100': { status: 'success', name: 'Amit Sharma' },
          'SP200': { status: 'success', name: 'Sangeeta Rao' },
          '123': { status: 'success', name: 'Numeric Sponsor' }
        };
        if (db[spid]) resolve(db[spid]);
        else resolve({ status: 'not_found' });
      }, 300 + Math.random()*300);
    });
  }

  // main lookup function (tries real AJAX first, falls back to mock)
  const lookupSponsor = debounce(function(){
    const spid = ($('#fldvSpUId').value || '').trim();
    const nameInput = $('#fldvSPName');
    const errDiv = $('#SponsrErrMsg');

    if (!spid) {
      nameInput.value = '';
      errDiv.innerHTML = '';
      console.log('lookup aborted: empty input');
      return;
    }

    const url = 'get_sponsor.php?sponsor_id=' + encodeURIComponent(spid);
    console.log('Attempting request to', url, 'at', new Date().toISOString());

    // try real fetch
    fetch(url, { method: 'GET' })
      .then(resp => {
        if (!resp.ok) throw new Error('Bad response: ' + resp.status);
        return resp.json();
      })
      .then(data => {
        console.log('Server returned:', data);
        if (data && data.status === 'success') {
          nameInput.value = data.name || '';
          errDiv.innerHTML = "<span class='txtgrn'>Valid Sponsor</span>";
        } else if (data && data.status === 'not_found') {
          nameInput.value = '';
          errDiv.innerHTML = "<span class='txtred'>Invalid Sponsor ID</span>";
        } else {
          nameInput.value = '';
          errDiv.innerHTML = "<span class='txtred'>Error checking sponsor</span>";
        }
      })
      .catch(err => {
        // fallback to mock if real endpoint not reachable
        console.warn('Real fetch failed:', err.message, '- using mock data');
        mockFetchSponsor(spid).then(data => {
          console.log('Mock server returned:', data);
          if (data.status === 'success') {
            nameInput.value = data.name || '';
            errDiv.innerHTML = "<span class='txtgrn'>Valid Sponsor (mock)</span>";
          } else {
            nameInput.value = '';
            errDiv.innerHTML = "<span class='txtred'>Invalid Sponsor ID (mock)</span>";
          }
        });
      });

  }, 450); // 450 ms debounce

  // wire events
  on($('#fldvSpUId'), 'keyup', lookupSponsor);
  on($('#fldvSpUId'), 'change', lookupSponsor);
  on($('#fldvSpUId'), 'blur', function(){ lookupSponsor(); });

  // quick automated test: type "SP1" programmatically to show debounce in console
  setTimeout(() => {
    const el = $('#fldvSpUId');
    el.value = 'SP';
    el.dispatchEvent(new Event('keyup'));
    setTimeout(() => { el.value = 'SP100'; el.dispatchEvent(new Event('keyup')); }, 150);
    setTimeout(() => { el.value = 'SP100'; el.dispatchEvent(new Event('keyup')); }, 350);
    // result should be a single lookup after typing stops ~450ms after last keyup
  }, 600);
  </script>
</body>
</html>
