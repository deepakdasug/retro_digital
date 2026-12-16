(function () {
  /* ── Country data: flag emoji, name, dial code ── */
  const COUNTRIES = [
    {f:'🇦🇫',n:'Afghanistan',d:'+93'},{f:'🇦🇱',n:'Albania',d:'+355'},{f:'🇩🇿',n:'Algeria',d:'+213'},
    {f:'🇦🇩',n:'Andorra',d:'+376'},{f:'🇦🇴',n:'Angola',d:'+244'},{f:'🇦🇷',n:'Argentina',d:'+54'},
    {f:'🇦🇲',n:'Armenia',d:'+374'},{f:'🇦🇺',n:'Australia',d:'+61'},{f:'🇦🇹',n:'Austria',d:'+43'},
    {f:'🇦🇿',n:'Azerbaijan',d:'+994'},{f:'🇧🇭',n:'Bahrain',d:'+973'},{f:'🇧🇩',n:'Bangladesh',d:'+880'},
    {f:'🇧🇾',n:'Belarus',d:'+375'},{f:'🇧🇪',n:'Belgium',d:'+32'},{f:'🇧🇿',n:'Belize',d:'+501'},
    {f:'🇧🇯',n:'Benin',d:'+229'},{f:'🇧🇹',n:'Bhutan',d:'+975'},{f:'🇧🇴',n:'Bolivia',d:'+591'},
    {f:'🇧🇦',n:'Bosnia & Herzegovina',d:'+387'},{f:'🇧🇼',n:'Botswana',d:'+267'},
    {f:'🇧🇷',n:'Brazil',d:'+55'},{f:'🇧🇳',n:'Brunei',d:'+673'},{f:'🇧🇬',n:'Bulgaria',d:'+359'},
    {f:'🇧🇫',n:'Burkina Faso',d:'+226'},{f:'🇧🇮',n:'Burundi',d:'+257'},{f:'🇰🇭',n:'Cambodia',d:'+855'},
    {f:'🇨🇲',n:'Cameroon',d:'+237'},{f:'🇨🇦',n:'Canada',d:'+1'},{f:'🇨🇻',n:'Cape Verde',d:'+238'},
    {f:'🇨🇫',n:'Central African Republic',d:'+236'},{f:'🇹🇩',n:'Chad',d:'+235'},
    {f:'🇨🇱',n:'Chile',d:'+56'},{f:'🇨🇳',n:'China',d:'+86'},{f:'🇨🇴',n:'Colombia',d:'+57'},
    {f:'🇰🇲',n:'Comoros',d:'+269'},{f:'🇨🇬',n:'Congo',d:'+242'},{f:'🇨🇷',n:'Costa Rica',d:'+506'},
    {f:'🇭🇷',n:'Croatia',d:'+385'},{f:'🇨🇺',n:'Cuba',d:'+53'},{f:'🇨🇾',n:'Cyprus',d:'+357'},
    {f:'🇨🇿',n:'Czech Republic',d:'+420'},{f:'🇩🇰',n:'Denmark',d:'+45'},{f:'🇩🇯',n:'Djibouti',d:'+253'},
    {f:'🇩🇴',n:'Dominican Republic',d:'+1-809'},{f:'🇪🇨',n:'Ecuador',d:'+593'},
    {f:'🇪🇬',n:'Egypt',d:'+20'},{f:'🇸🇻',n:'El Salvador',d:'+503'},{f:'🇬🇶',n:'Equatorial Guinea',d:'+240'},
    {f:'🇪🇷',n:'Eritrea',d:'+291'},{f:'🇪🇪',n:'Estonia',d:'+372'},{f:'🇸🇿',n:'Eswatini',d:'+268'},
    {f:'🇪🇹',n:'Ethiopia',d:'+251'},{f:'🇫🇯',n:'Fiji',d:'+679'},{f:'🇫🇮',n:'Finland',d:'+358'},
    {f:'🇫🇷',n:'France',d:'+33'},{f:'🇬🇦',n:'Gabon',d:'+241'},{f:'🇬🇲',n:'Gambia',d:'+220'},
    {f:'🇬🇪',n:'Georgia',d:'+995'},{f:'🇩🇪',n:'Germany',d:'+49'},{f:'🇬🇭',n:'Ghana',d:'+233'},
    {f:'🇬🇷',n:'Greece',d:'+30'},{f:'🇬🇹',n:'Guatemala',d:'+502'},{f:'🇬🇳',n:'Guinea',d:'+224'},
    {f:'🇬🇾',n:'Guyana',d:'+592'},{f:'🇭🇹',n:'Haiti',d:'+509'},{f:'🇭🇳',n:'Honduras',d:'+504'},
    {f:'🇭🇰',n:'Hong Kong',d:'+852'},{f:'🇭🇺',n:'Hungary',d:'+36'},{f:'🇮🇸',n:'Iceland',d:'+354'},
    {f:'🇮🇳',n:'India',d:'+91'},{f:'🇮🇩',n:'Indonesia',d:'+62'},{f:'🇮🇷',n:'Iran',d:'+98'},
    {f:'🇮🇶',n:'Iraq',d:'+964'},{f:'🇮🇪',n:'Ireland',d:'+353'},{f:'🇮🇱',n:'Israel',d:'+972'},
    {f:'🇮🇹',n:'Italy',d:'+39'},{f:'🇯🇲',n:'Jamaica',d:'+1-876'},{f:'🇯🇵',n:'Japan',d:'+81'},
    {f:'🇯🇴',n:'Jordan',d:'+962'},{f:'🇰🇿',n:'Kazakhstan',d:'+7'},{f:'🇰🇪',n:'Kenya',d:'+254'},
    {f:'🇰🇼',n:'Kuwait',d:'+965'},{f:'🇰🇬',n:'Kyrgyzstan',d:'+996'},{f:'🇱🇦',n:'Laos',d:'+856'},
    {f:'🇱🇻',n:'Latvia',d:'+371'},{f:'🇱🇧',n:'Lebanon',d:'+961'},{f:'🇱🇸',n:'Lesotho',d:'+266'},
    {f:'🇱🇷',n:'Liberia',d:'+231'},{f:'🇱🇾',n:'Libya',d:'+218'},{f:'🇱🇮',n:'Liechtenstein',d:'+423'},
    {f:'🇱🇹',n:'Lithuania',d:'+370'},{f:'🇱🇺',n:'Luxembourg',d:'+352'},{f:'🇲🇴',n:'Macao',d:'+853'},
    {f:'🇲🇬',n:'Madagascar',d:'+261'},{f:'🇲🇼',n:'Malawi',d:'+265'},{f:'🇲🇾',n:'Malaysia',d:'+60'},
    {f:'🇲🇻',n:'Maldives',d:'+960'},{f:'🇲🇱',n:'Mali',d:'+223'},{f:'🇲🇹',n:'Malta',d:'+356'},
    {f:'🇲🇷',n:'Mauritania',d:'+222'},{f:'🇲🇺',n:'Mauritius',d:'+230'},{f:'🇲🇽',n:'Mexico',d:'+52'},
    {f:'🇲🇩',n:'Moldova',d:'+373'},{f:'🇲🇨',n:'Monaco',d:'+377'},{f:'🇲🇳',n:'Mongolia',d:'+976'},
    {f:'🇲🇪',n:'Montenegro',d:'+382'},{f:'🇲🇦',n:'Morocco',d:'+212'},{f:'🇲🇿',n:'Mozambique',d:'+258'},
    {f:'🇲🇲',n:'Myanmar',d:'+95'},{f:'🇳🇦',n:'Namibia',d:'+264'},{f:'🇳🇵',n:'Nepal',d:'+977'},
    {f:'🇳🇱',n:'Netherlands',d:'+31'},{f:'🇳🇿',n:'New Zealand',d:'+64'},{f:'🇳🇮',n:'Nicaragua',d:'+505'},
    {f:'🇳🇪',n:'Niger',d:'+227'},{f:'🇳🇬',n:'Nigeria',d:'+234'},{f:'🇲🇰',n:'North Macedonia',d:'+389'},
    {f:'🇳🇴',n:'Norway',d:'+47'},{f:'🇴🇲',n:'Oman',d:'+968'},{f:'🇵🇰',n:'Pakistan',d:'+92'},
    {f:'🇵🇸',n:'Palestine',d:'+970'},{f:'🇵🇦',n:'Panama',d:'+507'},{f:'🇵🇬',n:'Papua New Guinea',d:'+675'},
    {f:'🇵🇾',n:'Paraguay',d:'+595'},{f:'🇵🇪',n:'Peru',d:'+51'},{f:'🇵🇭',n:'Philippines',d:'+63'},
    {f:'🇵🇱',n:'Poland',d:'+48'},{f:'🇵🇹',n:'Portugal',d:'+351'},{f:'🇶🇦',n:'Qatar',d:'+974'},
    {f:'🇷🇴',n:'Romania',d:'+40'},{f:'🇷🇺',n:'Russia',d:'+7'},{f:'🇷🇼',n:'Rwanda',d:'+250'},
    {f:'🇸🇦',n:'Saudi Arabia',d:'+966'},{f:'🇸🇳',n:'Senegal',d:'+221'},{f:'🇷🇸',n:'Serbia',d:'+381'},
    {f:'🇸🇱',n:'Sierra Leone',d:'+232'},{f:'🇸🇬',n:'Singapore',d:'+65'},{f:'🇸🇰',n:'Slovakia',d:'+421'},
    {f:'🇸🇮',n:'Slovenia',d:'+386'},{f:'🇸🇴',n:'Somalia',d:'+252'},{f:'🇿🇦',n:'South Africa',d:'+27'},
    {f:'🇸🇸',n:'South Sudan',d:'+211'},{f:'🇪🇸',n:'Spain',d:'+34'},{f:'🇱🇰',n:'Sri Lanka',d:'+94'},
    {f:'🇸🇩',n:'Sudan',d:'+249'},{f:'🇸🇷',n:'Suriname',d:'+597'},{f:'🇸🇪',n:'Sweden',d:'+46'},
    {f:'🇨🇭',n:'Switzerland',d:'+41'},{f:'🇸🇾',n:'Syria',d:'+963'},{f:'🇹🇼',n:'Taiwan',d:'+886'},
    {f:'🇹🇯',n:'Tajikistan',d:'+992'},{f:'🇹🇿',n:'Tanzania',d:'+255'},{f:'🇹🇭',n:'Thailand',d:'+66'},
    {f:'🇹🇱',n:'Timor-Leste',d:'+670'},{f:'🇹🇬',n:'Togo',d:'+228'},{f:'🇹🇹',n:'Trinidad & Tobago',d:'+1-868'},
    {f:'🇹🇳',n:'Tunisia',d:'+216'},{f:'🇹🇷',n:'Turkey',d:'+90'},{f:'🇹🇲',n:'Turkmenistan',d:'+993'},
    {f:'🇺🇬',n:'Uganda',d:'+256'},{f:'🇺🇦',n:'Ukraine',d:'+380'},{f:'🇦🇪',n:'United Arab Emirates',d:'+971'},
    {f:'🇬🇧',n:'United Kingdom',d:'+44'},{f:'🇺🇸',n:'United States',d:'+1'},{f:'🇺🇾',n:'Uruguay',d:'+598'},
    {f:'🇺🇿',n:'Uzbekistan',d:'+998'},{f:'🇻🇪',n:'Venezuela',d:'+58'},{f:'🇻🇳',n:'Vietnam',d:'+84'},
    {f:'🇾🇪',n:'Yemen',d:'+967'},{f:'🇿🇲',n:'Zambia',d:'+260'},{f:'🇿🇼',n:'Zimbabwe',d:'+263'},
  ];

  function buildList(data) {
    const list = document.getElementById('ccList');
    if (!list) return;
    list.innerHTML = '';
    data.forEach(c => {
      const li = document.createElement('li');
      li.setAttribute('role', 'option');
      li.setAttribute('data-dial', c.d);
      li.setAttribute('data-flag', c.f);
      li.innerHTML = `<span class="cc-item-flag">${c.f}</span><span class="cc-item-name">${c.n}</span><span class="cc-item-dial">${c.d}</span>`;
      li.addEventListener('mousedown', e => {
        e.preventDefault(); // prevent blur before click
        selectCountry(c.f, c.d);
      });
      list.appendChild(li);
    });
    document.getElementById('ccNoResults').style.display = data.length ? 'none' : 'block';
  }

  function selectCountry(flag, dial) {
    document.getElementById('ccFlag').textContent = flag;
    document.getElementById('ccCode').textContent = dial;
    document.getElementById('contactCountryCode').value = dial;
    // mark selected
    document.querySelectorAll('#ccList li').forEach(li => {
      li.setAttribute('aria-selected', li.getAttribute('data-dial') === dial && li.getAttribute('data-flag') === flag ? 'true' : 'false');
    });
    closePicker();
    document.getElementById('contactPhone').focus();
  }

  function openPicker() {
    const picker = document.getElementById('ccPicker');
    picker.setAttribute('aria-expanded', 'true');
    document.getElementById('ccSearch').value = '';
    buildList(COUNTRIES);
    setTimeout(() => document.getElementById('ccSearch').focus(), 50);
  }

  function closePicker() {
    document.getElementById('ccPicker').setAttribute('aria-expanded', 'false');
  }

  document.addEventListener('DOMContentLoaded', function () {
    // openPicker builds the options on demand, including on the first open.
    const picker = document.getElementById('ccPicker');
    if (!picker) return;

    // Toggle on picker click (not on dropdown children)
    picker.addEventListener('click', function (e) {
      if (e.target.closest('.cc-dropdown')) return;
      picker.getAttribute('aria-expanded') === 'true' ? closePicker() : openPicker();
    });

    // Live search
    document.getElementById('ccSearch').addEventListener('input', function () {
      const q = this.value.toLowerCase().trim();
      const filtered = COUNTRIES.filter(c =>
        c.n.toLowerCase().includes(q) || c.d.includes(q)
      );
      buildList(filtered);
    });

    // Close on outside click
    document.addEventListener('click', function (e) {
      if (!picker.contains(e.target)) closePicker();
    });

    // Keyboard: Escape closes
    picker.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closePicker();
    });
  });
})();
