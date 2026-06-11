<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<style>
.tip-card { border-left: 4px solid var(--red); }
.tip-number { width:36px;height:36px;border-radius:50%;background:var(--red);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex-shrink:0;font-family:var(--font-head); }
.cat-btn { padding:8px 18px;border-radius:20px;border:1.5px solid var(--border2);background:var(--surface2);color:var(--text2);cursor:pointer;font-size:13px;font-weight:600;transition:all .2s; }
.cat-btn:hover,.cat-btn.active { background:var(--red);color:#fff;border-color:var(--red); }
.tip-section { display:none; }
.tip-section.active { display:block; }
.move-card { background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;margin-bottom:14px;cursor:pointer;transition:all .2s; }
.move-card:hover { border-color:var(--red); }
.move-card.open { border-color:var(--red); }
.move-details { display:none;margin-top:12px;padding-top:12px;border-top:1px solid var(--border);font-size:14px;color:var(--text2);line-height:1.7; }
.move-card.open .move-details { display:block; }
.dl-easy   { background:rgba(0,217,126,0.15);color:#00d97e;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700; }
.dl-medium { background:rgba(255,184,0,0.15);color:#ffb800;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700; }

/* Language Dropdown */
.lang-btn {
  padding:6px 12px; border-radius:20px;
  border:1.5px solid var(--border2); background:var(--surface2);
  color:var(--text2); cursor:pointer; font-size:13px; font-weight:600;
  transition:all .2s; white-space:nowrap;
}
.lang-btn:hover { border-color:var(--red); color:var(--red); background:var(--red-soft); }
.lang-btn.active { background:var(--red); color:#fff; border-color:var(--red); }
</style>

<div class="page-wrap">
  <div class="container" style="max-width:900px">

    <!-- Header + Language Dropdown -->
    <div class="page-header anim-fade-up">
      <div class="flex-between flex-wrap" style="gap:16px;align-items:flex-start">
        <div>
          <h1>🥊 <span id="pageTitle">Self Defense Tips</span></h1>
          <p id="pageSub">Knowledge is your first weapon. Learn techniques to stay safe.</p>
        </div>

        <!-- Language Dropdown -->
        <div class="lang-dropdown-wrap">
          <button class="lang-dropdown-btn" onclick="toggleLangMenu()" id="langBtn">
            <span id="selectedLang">🇬🇧 English</span>
            <span>▾</span>
          </button>
          <div class="lang-dropdown-menu" id="langMenu">
            <div class="lang-option selected" onclick="changeLang('en',this)">🇬🇧 English</div>
            <div class="lang-option" onclick="changeLang('hi',this)">🇮🇳 हिंदी</div>
            <div class="lang-option" onclick="changeLang('bn',this)">🇧🇩 বাংলা</div>
            <div class="lang-option" onclick="changeLang('pa',this)">🇮🇳 ਪੰਜਾਬੀ</div>
            <div class="lang-option" onclick="changeLang('gu',this)">🇮🇳 ગુજરાતી</div>
            <div class="lang-option" onclick="changeLang('ta',this)">🇮🇳 தமிழ்</div>
            <div class="lang-option" onclick="changeLang('ml',this)">🇮🇳 മലയാളം</div>
            <div class="lang-option" onclick="changeLang('ur',this)">🇵🇰 اردو</div>
            <div class="lang-option" onclick="changeLang('ne',this)">🇳🇵 नेपाली</div>
            <div class="lang-option" onclick="changeLang('zh',this)">🇨🇳 中文</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Warning Box -->
    <div class="card anim-fade-up anim-delay-1" id="warningBox" style="background:rgba(230,57,70,0.08);border-color:rgba(230,57,70,0.3);margin-bottom:24px;padding:16px 20px">
      <div class="flex-center">
        <span style="font-size:28px">⚠️</span>
        <div id="warningText">Always remember: Your safety is the priority. Run away if possible. Use these only when you have no other choice.
          <a href="tel:112" style="color:var(--red);font-weight:700;margin-left:8px" id="callLink">Call 112 →</a>
        </div>
      </div>
    </div>

    <!-- Category Tabs -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:28px" class="anim-fade-up anim-delay-2">
      <button class="cat-btn active" id="tab-awareness" onclick="showCat('awareness',this)">👁️ <span class="tab-label">Awareness</span></button>
      <button class="cat-btn" id="tab-moves" onclick="showCat('moves',this)">🥊 <span class="tab-label">Defense Moves</span></button>
      <button class="cat-btn" id="tab-escape" onclick="showCat('escape',this)">🏃 <span class="tab-label">Escape Tactics</span></button>
      <button class="cat-btn" id="tab-tools" onclick="showCat('tools',this)">🔧 <span class="tab-label">Safety Tools</span></button>
      <button class="cat-btn" id="tab-online" onclick="showCat('online',this)">💻 <span class="tab-label">Online Safety</span></button>
    </div>

    <!-- Content Sections -->
    <div id="cat-awareness" class="tip-section active"></div>
    <div id="cat-moves"     class="tip-section"></div>
    <div id="cat-escape"    class="tip-section"></div>
    <div id="cat-tools"     class="tip-section"></div>
    <div id="cat-online"    class="tip-section"></div>

    <!-- Bottom CTA -->
    <div class="card anim-fade-up" style="margin-top:32px;text-align:center;background:rgba(230,57,70,0.06);border-color:rgba(230,57,70,0.2)">
      <h3 id="ctaTitle">Practice Makes Prepared</h3>
      <p id="ctaSub" style="margin-bottom:20px">These techniques only work if you practice them with a trusted friend regularly.</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="<?= APP_URL ?>/pages/contacts.php" class="btn btn-primary">👥 <span id="ctaContacts">Add Emergency Contacts</span></a>
        <a href="<?= APP_URL ?>/pages/trip-mode.php" class="btn btn-outline">🗺️ <span id="ctaTrip">Try Trip Mode</span></a>
        <a href="tel:1091" class="btn btn-ghost">👩 <span id="ctaHelp">Women Helpline: 1091</span></a>
      </div>
    </div>

  </div>
</div>

<script>
// ═══════════════════════════════════════
//  ALL TRANSLATIONS
// ═══════════════════════════════════════
const T = {
en: {
  name:'🇬🇧 English', pageTitle:'Self Defense Tips',
  pageSub:'Knowledge is your first weapon. Learn techniques to stay safe.',
  warning:'Always remember: Your safety is the priority. Run away if possible. Use these only when you have no other choice.',
  callLink:'Call 112 →',
  tabs:['Awareness','Defense Moves','Escape Tactics','Safety Tools','Online Safety'],
  ctaTitle:'Practice Makes Prepared',
  ctaSub:'These techniques only work if you practice them regularly.',
  ctaContacts:'Add Emergency Contacts', ctaTrip:'Try Trip Mode', ctaHelp:'Women Helpline: 1091',
  awareness:[
    ['Trust Your Gut','If something feels wrong, it probably is. Your instincts are your most powerful safety tool. Never ignore that feeling of unease — leave immediately.'],
    ['Stay Alert, Not Paranoid','Keep your head up, look around. Avoid using phone while walking alone at night. Criminals target distracted people.'],
    ['Know Your Exits','In any location — mall, restaurant, party — always note the exits. This takes 5 seconds and can save your life.'],
    ['Walk Confidently','Walk with purpose. Keep your head up. Attackers target people who look unsure or distracted.'],
    ['Tell Someone Your Plans','Always tell a trusted person where you\'re going and when you expect to arrive. Use ShieldHer Trip Mode!'],
    ['Stay in Well-Lit Areas','Avoid shortcuts through alleys, isolated paths or dark areas — especially at night.'],
    ['Charge Your Phone','Keep your phone charged. A dead phone means no way to call for help. Carry a power bank.'],
    ['Vary Your Routine','Don\'t walk the same route at the same time every day. Change routes occasionally.'],
  ],
  moves:[
    ['Palm Strike','easy','✋','Strike with heel of palm. Aim for nose, chin or throat.','Keep fingers back, drive heel of palm forward. More effective than a fist for beginners.'],
    ['Groin Kick','easy','🦵','Most effective against male attackers.','Drive knee upward forcefully. Follow immediately by running.'],
    ['Elbow Strike','easy','💪','Elbows are the hardest part of body. Use at close range.','Swing elbow horizontally into the face or drive it backward into someone behind you.'],
    ['Wrist Grab Escape','easy','🤝','If someone grabs your wrist, rotate toward their thumb.','Rotate arm toward attacker\'s thumb and yank sharply. Works even against stronger people.'],
    ['Bear Hug Escape','medium','🐻','If grabbed from behind with arms pinned.','1) Drop weight by bending knees. 2) Stomp on their foot. 3) Drive head back into their face. 4) RUN.'],
    ['Chokehold Escape','medium','🙏','If someone grabs your throat from front.','1) Tuck chin. 2) Raise both arms between their arms with force. 3) Drop weight. 4) Strike and run.'],
  ],
  escape:[
    ['Scream "FIRE!" Not "Help!"','"FIRE!" causes immediate panic and people come running. More effective than "Help!"'],
    ['Create Distance Immediately','After any strike, run. Put maximum distance between you and the attacker.'],
    ['Run Toward Crowds','Run toward the busiest, most lit area. Enter a shop, restaurant, or public place.'],
    ['Drop Everything','If someone wants your bag or phone — give them. No object is worth your life.'],
    ['Use Your Voice','Scream continuously while escaping. It draws attention and signals helpers.'],
    ['Fake Confidence','Even if terrified, act confident. Stand tall, make eye contact. This alone can deter attackers.'],
  ],
  tools:[
    ['🔑','Keys Between Fingers','Hold keys between fingers as a weapon.','Always with you'],
    ['💨','Pepper Spray','Most effective legal personal safety tool. Aim for eyes.','Legal in India'],
    ['📱','ShieldHer App','Panic button, trip mode — accessible within seconds.','Always ready'],
    ['📢','Personal Alarm','120dB+ loud alarm draws immediate attention.','Very cheap'],
    ['🖊️','Pen / Pencil','Held in a fist, can be pressed into pressure points.','Always available'],
    ['📣','Whistle','Three blasts = international distress signal. Keep on keychain.','Cheap & effective'],
  ],
  online:[
    ['Don\'t Share Location Publicly','Never post your live location or home address on social media.'],
    ['Privacy Settings','Set all social accounts to private. Check who follows you regularly.'],
    ['Report & Block Immediately','Don\'t engage with harassers. Screenshot for evidence, then block and report.'],
    ['Cyber Crime Helpline','Report at cybercrime.gov.in or call 1930. Online harassment is a crime.'],
  ],
},
hi: {
  name:'🇮🇳 हिंदी', pageTitle:'आत्मरक्षा के टिप्स',
  pageSub:'ज्ञान आपका पहला हथियार है। सुरक्षित रहने के तरीके सीखें।',
  warning:'हमेशा याद रखें: आपकी सुरक्षा सबसे पहले है। हो सके तो भाग जाएं। इन तरीकों का उपयोग तभी करें जब कोई और रास्ता न हो।',
  callLink:'112 पर कॉल करें →',
  tabs:['जागरूकता','बचाव के तरीके','भागने के तरीके','सुरक्षा उपकरण','ऑनलाइन सुरक्षा'],
  ctaTitle:'अभ्यास से तैयारी होती है',
  ctaSub:'ये तकनीकें तभी काम करती हैं जब आप नियमित अभ्यास करें।',
  ctaContacts:'आपातकालीन संपर्क जोड़ें', ctaTrip:'ट्रिप मोड आज़माएं', ctaHelp:'महिला हेल्पलाइन: 1091',
  awareness:[
    ['अपनी अंतरात्मा पर भरोसा करें','अगर कुछ गलत लगे, तो वाकई गलत होता है। उस बेचैनी को नज़रअंदाज़ मत करें — तुरंत वहाँ से चले जाएं।'],
    ['सतर्क रहें','सिर ऊपर रखें, चारों तरफ देखें। रात को अकेले चलते समय फोन का इस्तेमाल न करें।'],
    ['बाहर निकलने के रास्ते जानें','किसी भी जगह — मॉल, रेस्टोरेंट — हमेशा निकास द्वार देखें।'],
    ['आत्मविश्वास से चलें','उद्देश्य के साथ चलें। हमलावर अनिश्चित लोगों को निशाना बनाते हैं।'],
    ['किसी को अपनी योजना बताएं','हमेशा किसी विश्वसनीय व्यक्ति को बताएं कि आप कहाँ जा रहे हैं। ShieldHer ट्रिप मोड उपयोग करें!'],
    ['रोशनी वाले इलाकों में रहें','गलियों, सुनसान रास्तों से बचें — खासकर रात में।'],
    ['फोन चार्ज रखें','फोन हमेशा चार्ज रखें। पावर बैंक रखें।'],
    ['अपनी दिनचर्या बदलते रहें','रोज़ एक ही रास्ते से एक ही समय पर न जाएं।'],
  ],
  moves:[
    ['हथेली का वार','easy','✋','हथेली की एड़ी से वार करें। नाक, ठुड्डी या गले पर निशाना लगाएं।','उंगलियाँ पीछे रखें, हथेली की एड़ी को आगे धकेलें।'],
    ['कमर पर लात','easy','🦵','पुरुष हमलावरों के खिलाफ सबसे प्रभावी।','घुटने को ज़ोर से ऊपर की ओर धकेलें। फिर तुरंत भागें।'],
    ['कोहनी का वार','easy','💪','कोहनी शरीर का सबसे कठोर हिस्सा है।','कोहनी को चेहरे पर मारें।'],
    ['कलाई पकड़ से बचाव','easy','🤝','अगर कोई कलाई पकड़े, अंगूठे की तरफ घुमाएं।','बाहु को अंगूठे की तरफ घुमाकर ज़ोर से खींचें।'],
    ['भालू गले से बचाव','medium','🐻','अगर पीछे से बाहें बंध जाएं।','1) वज़न गिराएं। 2) पैर पर कदम रखें। 3) सिर पीछे मारें। 4) भागें।'],
    ['गला पकड़ से बचाव','medium','🙏','अगर सामने से गला पकड़ा जाए।','1) ठुड्डी अंदर करें। 2) बाहें ऊपर उठाएं। 3) वार करें और भागें।'],
  ],
  escape:[
    ['"आग!" चिल्लाएं, "बचाओ!" नहीं','"आग!" सुनकर लोग तुरंत आते हैं। "बचाओ!" से ज़्यादा असरदार।'],
    ['तुरंत दूरी बनाएं','किसी भी वार के बाद भागें। हमलावर से दूरी बनाएं।'],
    ['भीड़ की तरफ भागें','सबसे व्यस्त और रोशनी वाली जगह की तरफ भागें।'],
    ['सब कुछ छोड़ दें','अगर कोई बैग या फोन माँगे — दे दें। कोई चीज़ जान से कीमती नहीं।'],
    ['आवाज़ का उपयोग करें','भागते समय लगातार चिल्लाएं।'],
    ['आत्मविश्वास दिखाएं','डरे हुए भी हों तो आत्मविश्वास दिखाएं।'],
  ],
  tools:[
    ['🔑','उंगलियों के बीच चाबी','चाबी को हथियार की तरह पकड़ें।','हमेशा साथ होती है'],
    ['💨','पेपर स्प्रे','सबसे प्रभावी कानूनी सुरक्षा उपकरण।','भारत में कानूनी'],
    ['📱','ShieldHer ऐप','पैनिक बटन — सेकंडों में उपलब्ध।','हमेशा तैयार'],
    ['📢','व्यक्तिगत अलार्म','तेज़ अलार्म तुरंत ध्यान आकर्षित करता है।','बहुत सस्ता'],
    ['🖊️','कलम / पेंसिल','मुट्ठी में पकड़ी कलम दबाव बिंदुओं पर काम करती है।','हमेशा उपलब्ध'],
    ['📣','सीटी','तीन बार सीटी = अंतर्राष्ट्रीय संकट संकेत।','सस्ती और असरदार'],
  ],
  online:[
    ['सार्वजनिक रूप से लोकेशन न शेयर करें','सोशल मीडिया पर लाइव लोकेशन कभी न डालें।'],
    ['प्राइवेसी सेटिंग','सभी सोशल अकाउंट प्राइवेट रखें।'],
    ['तुरंत रिपोर्ट और ब्लॉक करें','हैरेसर्स से बात न करें। स्क्रीनशॉट लें, ब्लॉक करें।'],
    ['साइबर क्राइम हेल्पलाइन','cybercrime.gov.in पर रिपोर्ट करें या 1930 पर कॉल करें।'],
  ],
},
bn: {
  name:'🇧🇩 বাংলা', pageTitle:'আত্মরক্ষার টিপস',
  pageSub:'জ্ঞান আপনার প্রথম অস্ত্র। নিরাপদ থাকার কৌশল শিখুন।',
  warning:'সবসময় মনে রাখবেন: আপনার নিরাপত্তা সবার আগে। সম্ভব হলে পালিয়ে যান।',
  callLink:'112 তে কল করুন →',
  tabs:['সচেতনতা','প্রতিরক্ষা কৌশল','পালানোর কৌশল','নিরাপত্তা সরঞ্জাম','অনলাইন নিরাপত্তা'],
  ctaTitle:'অনুশীলনই প্রস্তুতি', ctaSub:'নিয়মিত অনুশীলন করুন।',
  ctaContacts:'জরুরি যোগাযোগ যোগ করুন', ctaTrip:'ট্রিপ মোড ব্যবহার করুন', ctaHelp:'মহিলা হেল্পলাইন: 1091',
  awareness:[
    ['আপনার অন্তরের কথা বিশ্বাস করুন','কিছু ভুল মনে হলে, সম্ভবত তাই। সেই অস্বস্তির অনুভূতি উপেক্ষা করবেন না।'],
    ['সতর্ক থাকুন','মাথা উঁচু রাখুন। রাতে একা হাঁটার সময় ফোন ব্যবহার এড়িয়ে চলুন।'],
    ['বের হওয়ার পথ জানুন','যেকোনো জায়গায় সবসময় বের হওয়ার পথ লক্ষ্য করুন।'],
    ['আত্মবিশ্বাসের সাথে হাঁটুন','উদ্দেশ্যের সাথে হাঁটুন। আক্রমণকারীরা অনিশ্চিত মানুষদের লক্ষ্য করে।'],
    ['কাউকে পরিকল্পনা জানান','কোথায় যাচ্ছেন কাউকে বলুন। ShieldHer ট্রিপ মোড ব্যবহার করুন!'],
    ['আলোকিত এলাকায় থাকুন','গলি বা অন্ধকার পথ এড়িয়ে চলুন।'],
    ['ফোন চার্জ রাখুন','সবসময় ফোন চার্জ রাখুন। পাওয়ার ব্যাংক রাখুন।'],
    ['নিয়মিত পথ বদলান','প্রতিদিন একই পথে যাবেন না।'],
  ],
  moves:[
    ['হাতের তালু দিয়ে আঘাত','easy','✋','হাতের তালুর গোড়া দিয়ে আঘাত করুন।','আঙুল পিছনে রাখুন, তালুর গোড়া সামনে ঠেলুন।'],
    ['কুঁচকিতে লাথি','easy','🦵','পুরুষ আক্রমণকারীর বিরুদ্ধে সবচেয়ে কার্যকর।','হাঁটু জোরে উপরে তুলুন। তারপর দৌড়ান।'],
    ['কনুইয়ের আঘাত','easy','💪','কনুই শরীরের সবচেয়ে কঠিন অংশ।','কনুই মুখে মারুন।'],
    ['কব্জি ধরা থেকে মুক্তি','easy','🤝','কব্জি ধরলে বুড়ো আঙুলের দিকে ঘোরান।','বুড়ো আঙুলের দিকে ঘুরিয়ে জোরে টানুন।'],
    ['পেছন থেকে পালানো','medium','🐻','পেছন থেকে ধরলে।','১) ওজন নামান। ২) পায়ে পা দিন। ৩) দৌড়ান।'],
    ['গলা ধরা থেকে মুক্তি','medium','🙏','গলা ধরলে।','১) থুতনি ভেতরে করুন। ২) হাত উপরে তুলুন। ৩) আঘাত করে দৌড়ান।'],
  ],
  escape:[
    ['"আগুন!" চিৎকার করুন','"আগুন!" শুনে মানুষ দ্রুত সাড়া দেয়।'],
    ['তাৎক্ষণিক দূরত্ব তৈরি করুন','আঘাতের পর দৌড়ান।'],
    ['ভিড়ের দিকে দৌড়ান','আলোকিত ব্যস্ত জায়গায় যান।'],
    ['সব ছেড়ে দিন','বাগ বা ফোন চাইলে দিয়ে দিন।'],
    ['আওয়াজ করুন','পালানোর সময় চিৎকার করুন।'],
    ['আত্মবিশ্বাস দেখান','ভয় পেলেও আত্মবিশ্বাসী থাকুন।'],
  ],
  tools:[
    ['🔑','আঙুলের মাঝে চাবি','হাতিয়ার হিসেবে ব্যবহার করুন।','সবসময় সাথে'],
    ['💨','পেপার স্প্রে','সবচেয়ে কার্যকর আইনি অস্ত্র।','ভারতে আইনি'],
    ['📱','ShieldHer অ্যাপ','প্যানিক বটন — সেকেন্ডে ব্যবহারযোগ্য।','সবসময় প্রস্তুত'],
    ['📢','ব্যক্তিগত অ্যালার্ম','জোরে অ্যালার্ম মনোযোগ আকর্ষণ করে।','সস্তা'],
    ['🖊️','কলম','চাপের জায়গায় ব্যবহার করুন।','সবসময় পাওয়া যায়'],
    ['📣','বাঁশি','তিনটি বাঁশি = বিপদ সংকেত।','সস্তা ও কার্যকর'],
  ],
  online:[
    ['অবস্থান শেয়ার করবেন না','সোশ্যাল মিডিয়ায় লাইভ লোকেশন দেবেন না।'],
    ['প্রাইভেসি সেটিংস','সব অ্যাকাউন্ট প্রাইভেট রাখুন।'],
    ['রিপোর্ট ও ব্লক করুন','হয়রানিকারীদের সাথে কথা বলবেন না।'],
    ['সাইবার ক্রাইম হেল্পলাইন','cybercrime.gov.in বা 1930।'],
  ],
},
pa: {
  name:'🇮🇳 ਪੰਜਾਬੀ', pageTitle:'ਸਵੈ-ਰੱਖਿਆ ਦੇ ਸੁਝਾਅ',
  pageSub:'ਗਿਆਨ ਤੁਹਾਡਾ ਪਹਿਲਾ ਹਥਿਆਰ ਹੈ।',
  warning:'ਹਮੇਸ਼ਾ ਯਾਦ ਰੱਖੋ: ਤੁਹਾਡੀ ਸੁਰੱਖਿਆ ਸਭ ਤੋਂ ਪਹਿਲਾਂ ਹੈ।',
  callLink:'112 ਤੇ ਕਾਲ ਕਰੋ →',
  tabs:['ਜਾਗਰੂਕਤਾ','ਬਚਾਅ ਦੇ ਤਰੀਕੇ','ਭੱਜਣ ਦੇ ਤਰੀਕੇ','ਸੁਰੱਖਿਆ ਸੰਦ','ਔਨਲਾਈਨ ਸੁਰੱਖਿਆ'],
  ctaTitle:'ਅਭਿਆਸ ਨਾਲ ਤਿਆਰੀ ਹੁੰਦੀ ਹੈ', ctaSub:'ਨਿਯਮਿਤ ਅਭਿਆਸ ਕਰੋ।',
  ctaContacts:'ਐਮਰਜੈਂਸੀ ਸੰਪਰਕ ਜੋੜੋ', ctaTrip:'ਟਰਿੱਪ ਮੋਡ ਅਜ਼ਮਾਓ', ctaHelp:'ਔਰਤਾਂ ਹੈਲਪਲਾਈਨ: 1091',
  awareness:[
    ['ਆਪਣੇ ਦਿਲ ਦੀ ਗੱਲ ਮੰਨੋ','ਜੇ ਕੁਝ ਗਲਤ ਲੱਗੇ, ਤੁਰੰਤ ਉੱਥੋਂ ਚਲੇ ਜਾਓ।'],
    ['ਸੁਚੇਤ ਰਹੋ','ਸਿਰ ਉੱਚਾ ਰੱਖੋ। ਰਾਤ ਨੂੰ ਫੋਨ ਦੀ ਵਰਤੋਂ ਨਾ ਕਰੋ।'],
    ['ਬਾਹਰ ਜਾਣ ਦੇ ਰਸਤੇ ਜਾਣੋ','ਕਿਸੇ ਵੀ ਜਗ੍ਹਾ ਨਿਕਾਸ ਦੇਖੋ।'],
    ['ਵਿਸ਼ਵਾਸ ਨਾਲ ਚੱਲੋ','ਉਦੇਸ਼ ਨਾਲ ਚੱਲੋ।'],
    ['ਕਿਸੇ ਨੂੰ ਯੋਜਨਾ ਦੱਸੋ','ਕਿੱਥੇ ਜਾ ਰਹੇ ਹੋ ਕਿਸੇ ਨੂੰ ਦੱਸੋ।'],
    ['ਰੋਸ਼ਨੀ ਵਾਲੀਆਂ ਥਾਵਾਂ ਤੇ ਰਹੋ','ਹਨੇਰੇ ਰਸਤਿਆਂ ਤੋਂ ਬਚੋ।'],
    ['ਫੋਨ ਚਾਰਜ ਰੱਖੋ','ਫੋਨ ਹਮੇਸ਼ਾ ਚਾਰਜ ਰੱਖੋ।'],
    ['ਆਪਣੀ ਰੁਟੀਨ ਬਦਲੋ','ਹਰ ਰੋਜ਼ ਇੱਕੋ ਰਸਤੇ ਤੋਂ ਨਾ ਜਾਓ।'],
  ],
  moves:[
    ['ਹਥੇਲੀ ਦਾ ਵਾਰ','easy','✋','ਹਥੇਲੀ ਦੀ ਅੱਡੀ ਨਾਲ ਵਾਰ ਕਰੋ।','ਉਂਗਲਾਂ ਪਿੱਛੇ, ਹਥੇਲੀ ਅੱਗੇ।'],
    ['ਕਮਰ ਤੇ ਲੱਤ','easy','🦵','ਸਭ ਤੋਂ ਪ੍ਰਭਾਵਸ਼ਾਲੀ ਵਾਰ।','ਗੋਡਾ ਜ਼ੋਰ ਨਾਲ ਉੱਪਰ। ਫਿਰ ਭੱਜੋ।'],
    ['ਕੂਹਣੀ ਦਾ ਵਾਰ','easy','💪','ਕੂਹਣੀ ਸਭ ਤੋਂ ਸਖ਼ਤ ਹਿੱਸਾ।','ਚਿਹਰੇ ਤੇ ਮਾਰੋ।'],
    ['ਗੁੱਟ ਤੋਂ ਬਚਾਅ','easy','🤝','ਅੰਗੂਠੇ ਵੱਲ ਘੁਮਾਓ।','ਜ਼ੋਰ ਨਾਲ ਖਿੱਚੋ।'],
    ['ਪਿੱਛੋਂ ਫੜਨ ਤੋਂ ਬਚਾਅ','medium','🐻','੧) ਭਾਰ ਸੁੱਟੋ। ੨) ਪੈਰ ਤੇ ਕਦਮ। ੩) ਭੱਜੋ।','ਤੁਰੰਤ ਭੱਜੋ।'],
    ['ਗਲਾ ਤੋਂ ਬਚਾਅ','medium','🙏','੧) ਠੋਡੀ ਅੰਦਰ। ੨) ਬਾਹਾਂ ਉੱਪਰ। ੩) ਭੱਜੋ।','ਤੁਰੰਤ ਭੱਜੋ।'],
  ],
  escape:[
    ['"ਅੱਗ!" ਚੀਕੋ','"ਅੱਗ!" ਸੁਣ ਕੇ ਲੋਕ ਤੁਰੰਤ ਆਉਂਦੇ ਹਨ।'],
    ['ਤੁਰੰਤ ਦੂਰੀ ਬਣਾਓ','ਵਾਰ ਤੋਂ ਬਾਅਦ ਭੱਜੋ।'],
    ['ਭੀੜ ਵੱਲ ਭੱਜੋ','ਰੋਸ਼ਨੀ ਵਾਲੀ ਜਗ੍ਹਾ ਭੱਜੋ।'],
    ['ਸਭ ਕੁਝ ਛੱਡ ਦਿਓ','ਜਾਨ ਸਭ ਤੋਂ ਕੀਮਤੀ ਹੈ।'],
    ['ਆਵਾਜ਼ ਦੀ ਵਰਤੋਂ ਕਰੋ','ਭੱਜਦੇ ਸਮੇਂ ਚੀਕੋ।'],
    ['ਵਿਸ਼ਵਾਸ ਦਿਖਾਓ','ਡਰੇ ਹੋਏ ਵੀ ਵਿਸ਼ਵਾਸ ਦਿਖਾਓ।'],
  ],
  tools:[
    ['🔑','ਉਂਗਲਾਂ ਵਿਚਕਾਰ ਚਾਬੀ','ਹਥਿਆਰ ਵਜੋਂ ਵਰਤੋ।','ਹਮੇਸ਼ਾ ਨਾਲ'],
    ['💨','ਪੇਪਰ ਸਪ੍ਰੇ','ਸਭ ਤੋਂ ਅਸਰਦਾਰ।','ਕਾਨੂੰਨੀ'],
    ['📱','ShieldHer ਐਪ','ਪੈਨਿਕ ਬਟਨ।','ਹਮੇਸ਼ਾ ਤਿਆਰ'],
    ['📢','ਅਲਾਰਮ','ਉੱਚੀ ਆਵਾਜ਼।','ਸਸਤਾ'],
    ['🖊️','ਕਲਮ','ਦਬਾਅ ਵਾਲੀਆਂ ਥਾਵਾਂ ਤੇ।','ਉਪਲਬਧ'],
    ['📣','ਸੀਟੀ','ਤਿੰਨ ਵਾਰ = ਖ਼ਤਰੇ ਦਾ ਸੰਕੇਤ।','ਸਸਤੀ'],
  ],
  online:[
    ['ਟਿਕਾਣਾ ਸਾਂਝਾ ਨਾ ਕਰੋ','ਸੋਸ਼ਲ ਮੀਡੀਆ ਤੇ ਲੋਕੇਸ਼ਨ ਨਾ ਦਿਓ।'],
    ['ਪ੍ਰਾਈਵੇਸੀ ਸੈਟਿੰਗ','ਅਕਾਊਂਟ ਪ੍ਰਾਈਵੇਟ ਰੱਖੋ।'],
    ['ਬਲਾਕ ਕਰੋ','ਪਰੇਸ਼ਾਨ ਕਰਨ ਵਾਲਿਆਂ ਨੂੰ ਬਲਾਕ ਕਰੋ।'],
    ['ਸਾਈਬਰ ਕ੍ਰਾਈਮ','cybercrime.gov.in ਜਾਂ 1930।'],
  ],
},
gu: {
  name:'🇮🇳 ગુજરાતી', pageTitle:'આત્મ-રક્ષણ ટિપ્સ',
  pageSub:'જ્ઞાન એ તમારું પ્રથમ શસ્ત્ર છે।',
  warning:'હંમેશા યાદ રાખો: તમારી સુરક્ષા સૌ પ્રથમ છે।',
  callLink:'112 પર કૉલ કરો →',
  tabs:['જાગૃતિ','બચાવ ચાલ','ભાગવાની રીતો','સુરક્ષા સાધનો','ઓનલાઈન સુરક્ષા'],
  ctaTitle:'અભ્યાસ એ તૈયારી છે', ctaSub:'નિયમિત અભ્યાસ કરો।',
  ctaContacts:'કટોકટી સંપર્ક ઉમેરો', ctaTrip:'ટ્રિપ મોડ અજમાવો', ctaHelp:'મહિલા હેલ્પલાઈન: 1091',
  awareness:[
    ['તમારી લાગણી પર વિશ્વાસ','ખોટું લાગે તો તરત ત્યાંથી જઈ.'],
    ['સતર્ક રહો','માથું ઊંચું રાખો। ફોન ટાળો।'],
    ['નીકળવાના રસ્તા','ઓળખો।'],
    ['આત્મવિશ્વાસ','ઉદ્દેશ સાથે ચાલો।'],
    ['કોઈને જણાવો','ક્યાં જઈ રહ્યા છો।'],
    ['પ્રકાશ વિસ્તાર','ઘેરા રસ્તા ટાળો।'],
    ['ફોન ચાર્જ','પાવર બેંક રાખો।'],
    ['માર્ગ બદલો','એ જ રસ્તે ન જાઓ।'],
  ],
  moves:[
    ['હથેળીનો ઘા','easy','✋','નાક/ઘળા પર।','ઘા ઠોકો।'],
    ['ઇડુપ્પ ઉ઼તૈ','easy','🦵','ઘૂંટણ ઉપર।','ભાગો।'],
    ['કોણીઘા','easy','💪','ચહેરે।','ઠોકો।'],
    ['કાંડું','easy','🤝','અંગૂઠા ફેરવ।','ઝૂટ।'],
    ['Bear Hug','medium','🐻','ઘૂ, પા, ભાગ।','ભાગો।'],
    ['ગળ','medium','🙏','ઠ, ઉ, ઘ, ભ।','ભાગો।'],
  ],
  escape:[
    ['"આગ!" બૂમ','ધ्यान खेंचे।'],
    ['ભાગ','ઘા પછી ભાગ।'],
    ['ભીડ','ઉગ、ᚨ、ᚨ、ᚨ।'],
    ['છોડ','જ઼ivaᚱ ᚱakhvo।'],
    ['અ٤ \u0a35','ᚨᚨ।'],
    ['Confidence','ᚱakhvo।'],
  ],
  tools:[
    ['🔑','ᚨ','ᚨ।','ᚨ'],['💨','ᚨ','ᚨ।','ᚨ'],['📱','ShieldHer','ᚨ।','ᚨ'],
    ['📢','ᚨ','ᚨ।','ᚨ'],['🖊️','ᚨ','ᚨ।','ᚨ'],['📣','ᚨ','ᚨ।','ᚨ'],
  ],
  online:[['ᚨ','ᚨ।'],['ᚨ','ᚨ।'],['ᚨ','ᚨ।'],['ᚨ','ᚨ।']],
},
ta: {
  name:'🇮🇳 தமிழ்', pageTitle:'சுய பாதுகாப்பு குறிப்புகள்',
  pageSub:'அறிவு உங்கள் முதல் ஆயுதம்।',
  warning:'எப்போதும் நினைவில் வையுங்கள்: உங்கள் பாதுகாப்பு முதன்மையானது।',
  callLink:'112 அழையுங்கள் →',
  tabs:['விழிப்புணர்வு','பாதுகாப்பு நுட்பங்கள்','தப்பிக்கும் வழிகள்','பாதுகாப்பு கருவிகள்','ஆன்லைன் பாதுகாப்பு'],
  ctaTitle:'பயிற்சியே தயார்நிலை', ctaSub:'தொடர்ந்து பயிற்சி செய்யுங்கள்।',
  ctaContacts:'அவசர தொடர்புகளை சேருங்கள்', ctaTrip:'பயண முறை முயற்சிக்கவும்', ctaHelp:'பெண்கள் உதவி: 1091',
  awareness:[
    ['உள்மனதை நம்புங்கள்','தவறு என்று தோன்றினால் உடனே அங்கிருந்து செல்லுங்கள்।'],
    ['விழிப்புடன் இருங்கள்','தலையை உயர்த்தி பாருங்கள்। தொலைபேசி தவிர்க்கவும்।'],
    ['வெளியேற்றும் வழிகள்','எங்கும் வெளியேறும் வழி பாருங்கள்।'],
    ['நம்பிக்கையுடன் நடங்கள்','நோக்கத்துடன் நடங்கள்।'],
    ['திட்டம் சொல்லுங்கள்','எங்கு போகிறீர்கள் கூறுங்கள்।'],
    ['வெளிச்சமான பகுதி','இருண்ட இடம் தவிர்க்கவும்।'],
    ['தொலைபேசி சார்ஜ்','பவர் பேங்க் வையுங்கள்।'],
    ['வழக்கம் மாற்றுங்கள்','ஒரே வழியில் செல்லாதீர்கள்।'],
  ],
  moves:[
    ['உள்ளங்கை அடி','easy','✋','மூக்கு/கன்னம்/தொண்டை குறிவையுங்கள்।','விரல் பின்னால்; தள்ளுங்கள்।'],
    ['இடுப்பு உதை','easy','🦵','முழங்கால் மேலே।','ஓடுங்கள்।'],
    ['முழங்கை அடி','easy','💪','முகத்தில் அடியுங்கள்।','கடினமான பகுதி।'],
    ['மணிக்கட்டு விடுதலை','easy','🤝','கட்டை விரல் திசை।','ஆணித்தரமாக இழுங்கள்।'],
    ['பின் தாக்குதல்','medium','🐻','1) ஓடுங்கள் 2) மிதியுங்கள்।','தப்பிக்கவும்।'],
    ['தொண்டை விடுதலை','medium','🙏','1) தாடை 2) கைகள் 3) ஓடுங்கள்।','தப்பிக்கவும்।'],
  ],
  escape:[
    ['"தீ!" என்று கத்துங்கள்','மக்கள் விரைவாக வருவார்கள்।'],
    ['தூரம் உருவாக்குங்கள்','அடிக்கு பிறகு ஓடுங்கள்।'],
    ['கூட்டம் நோக்கி','வெளிச்சமான இடம் செல்லுங்கள்।'],
    ['எல்லாவற்றையும் விடுங்கள்','உயிர் முக்கியம்।'],
    ['குரல் பயன்படுத்துங்கள்','ஓடும்போது கத்துங்கள்।'],
    ['நம்பிக்கை காட்டுங்கள்','நேராக நிற்கவும்।'],
  ],
  tools:[
    ['🔑','விரல் சாவி','ஆயுதமாக வையுங்கள்।','எப்போதும் உடன்'],
    ['💨','மிளகு ஸ்ப்ரே','கண்களை குறிவையுங்கள்।','சட்டப்பூர்வம்'],
    ['📱','ShieldHer','பீதி பொத்தான்।','தயாராக'],
    ['📢','அலாரம்','கவனத்தை ஈர்க்கும்।','மலிவானது'],
    ['🖊️','பேனா','அழுத்த புள்ளிகள்।','கிடைக்கும்'],
    ['📣','விசில்','மூன்று = ஆபத்து।','மலிவானது'],
  ],
  online:[
    ['இடம் வெளியிடாதீர்கள்','சமூக ஊடகத்தில் இடம் வேண்டாம்।'],
    ['தனியுரிமை','அக்கவுண்ட் தனிப்பட்டதாக।'],
    ['புகாரளியுங்கள்','ஹேரஸர்களை புகாரளியுங்கள்।'],
    ['சைபர் கிரைம்','cybercrime.gov.in அல்லது 1930।'],
  ],
},
ml: {
  name:'🇮🇳 മലയാളം', pageTitle:'ആത്മരക്ഷ നുറുങ്ങുകൾ',
  pageSub:'അറിവ് നിങ്ങളുടെ ആദ്യ ആയുധമാണ്।',
  warning:'എല്ലായ്പ്പോഴും ഓർക്കുക: നിങ്ങളുടെ സുരക്ഷ ഒന്നാമതാണ്।',
  callLink:'112 വിളിക്കുക →',
  tabs:['ജാഗ്രത','പ്രതിരോധ നടപടികൾ','രക്ഷപ്പെടൽ','സുരക്ഷ ഉപകരണങ്ങൾ','ഓൺലൈൻ സുരക്ഷ'],
  ctaTitle:'പരിശീലനം തയ്യാറെടുപ്പ്', ctaSub:'നിയമിതമായി പരിശീലിക്കുക।',
  ctaContacts:'അടിയന്തിര ബന്ധങ്ങൾ', ctaTrip:'ട്രിപ്പ് മോഡ്', ctaHelp:'വനിത ഹെൽപ്‌ലൈൻ: 1091',
  awareness:[
    ['അന്തരാളം വിശ്വസിക്കുക','തെറ്റ് തോന്നിയാൽ ഉടനടി ഇറങ്ങുക।'],
    ['ജാഗ്രതയോടെ','തല ഉയർത്തി ശ്രദ്ധിക്കുക।'],
    ['വഴി അറിയുക','പുറത്തിറങ്ങാനുള്ള വഴി ശ്രദ്ധിക്കുക।'],
    ['ആത്മവിശ്വാസം','ലക്ഷ്യത്തോടെ നടക്കുക।'],
    ['ആരോടെങ്കിലും പറയുക','എവിടെ പോകുന്നു।'],
    ['വെളിച്ചമുള്ള ഇടം','ഇരുട്ടുള്ള ഇടം ഒഴിവാക്കുക।'],
    ['ഫോൺ ചാർജ്','പവർ ബാങ്ക് കൊണ്ടുനടക്കുക।'],
    ['പതിവ് മാറ്റുക','ഒരേ വഴി ഒഴിവാക്കുക।'],
  ],
  moves:[
    ['ഉള്ളംകൈ അടി','easy','✋','മൂക്ക്/ഗള ലക്ഷ്യമിടുക।','വിരലുകൾ പിറകോട്ട്।'],
    ['ഇടുപ്പ് ലക്ഷ്യം','easy','🦵','മുട്ട് മേലോട്ട്।','ഓടുക।'],
    ['മുട്ടുകൈ','easy','💪','മുഖത്ത്।','കടുപ്പം।'],
    ['കൈ വിടുതൽ','easy','🤝','തള്ളവിരൽ ദിശ।','ഇഴക്കുക।'],
    ['പിറകിൽ നിന്ന്','medium','🐻','1) ഭാരം 2) ചവിട്ട് 3) ഓടുക।',''],
    ['ഗള പിടിത്തം','medium','🙏','1) താടി 2) കൈ 3) ഓടുക।',''],
  ],
  escape:[
    ['"തീ!" നിലവിളിക്കുക','ആളുകൾ വരും।'],
    ['ദൂരം','ഓടുക।'],
    ['ജനക്കൂട്ടം','വെളിച്ചമുള്ള ഇടം।'],
    ['വിട്ടുകൊടുക്കുക','ജീവൻ പ്രധാനം।'],
    ['ശബ്ദം','ഓടുമ്പോൾ നിലവിളിക്കുക।'],
    ['ആത്മവിശ്വാസം','നേരെ നിൽക്കുക।'],
  ],
  tools:[
    ['🔑','താക്കോൽ','ആയുധം।','കൂടെ'],
    ['💨','പെപ്പർ','കണ്ണ് ലക്ഷ്യം।','നിയമം'],
    ['📱','ShieldHer','പാനിക്।','തയ്യാർ'],
    ['📢','അലാറം','ശ്രദ്ധ।','ചെലവ് കുറഞ്ഞ'],
    ['🖊️','പേന','സമ്മർദ്ദ。','ലഭ്യം'],
    ['📣','വിസിൽ','മൂന്ന്=ആപത്ത്।','ചെലവ് കുറഞ്ഞ'],
  ],
  online:[
    ['ലൊക്കേഷൻ പങ്കിടരുത്',''],
    ['പ്രൈവസി',''],
    ['ബ്ലോക്ക്',''],
    ['സൈബർ ക്രൈം','1930'],
  ],
},
ur: {
  name:'🇵🇰 اردو', pageTitle:'خود حفاظتی کے طریقے',
  pageSub:'علم آپ کا پہلا ہتھیار ہے۔',
  warning:'ہمیشہ یاد رکھیں: آپ کی حفاظت سب سے پہلے ہے۔ ممکن ہو تو بھاگ جائیں۔',
  callLink:'112 پر کال کریں →',
  tabs:['آگاہی','دفاعی طریقے','فرار کے طریقے','حفاظتی اوزار','آن لائن حفاظت'],
  ctaTitle:'مشق سے تیاری ہوتی ہے', ctaSub:'باقاعدگی سے مشق کریں۔',
  ctaContacts:'ہنگامی رابطے شامل کریں', ctaTrip:'ٹرپ موڈ آزمائیں', ctaHelp:'خواتین ہیلپ لائن: 1091',
  awareness:[
    ['دل کی بات مانیں','غلط لگے تو فوری چلے جائیں۔'],
    ['چوکس رہیں','سر اٹھا کر چلیں۔'],
    ['راستے جانیں','نکلنے کے راستے دیکھیں۔'],
    ['اعتماد سے چلیں','مقصد کے ساتھ چلیں۔'],
    ['منصوبہ بتائیں','کہاں جا رہے ہیں بتائیں۔'],
    ['روشن علاقہ','اندھیری جگہ سے بچیں۔'],
    ['فون چارج','پاور بینک رکھیں۔'],
    ['معمول بدلیں','ایک ہی راستے سے نہ جائیں۔'],
  ],
  moves:[
    ['ہتھیلی کا وار','easy','✋','ناک/گلے پر نشانہ۔','ہتھیلی آگے دھکیلیں۔'],
    ['کمر پر لات','easy','🦵','گھٹنا اوپر۔','پھر بھاگیں۔'],
    ['کہنی کا وار','easy','💪','چہرے پر۔','مارو۔'],
    ['کلائی سے آزادی','easy','🤝','انگوٹھے کی طرف۔','کھینچیں۔'],
    ['پیچھے سے پکڑ','medium','🐻','وزن گرائیں، بھاگیں۔',''],
    ['گلا پکڑ','medium','🙏','ٹھوڑی، بازو، بھاگیں۔',''],
  ],
  escape:[
    ['"آگ!" چیخیں','لوگ آتے ہیں۔'],
    ['فاصلہ','بھاگیں۔'],
    ['بھیڑ کی طرف','روشن جگہ۔'],
    ['چھوڑ دیں','جان قیمتی ہے۔'],
    ['آواز','چیختے رہیں۔'],
    ['اعتماد','دکھائیں۔'],
  ],
  tools:[
    ['🔑','چابی','ہتھیار۔','ساتھ'],
    ['💨','پیپر سپرے','آنکھوں پر۔','قانونی'],
    ['📱','ShieldHer','پینک بٹن۔','تیار'],
    ['📢','الارم','توجہ کھینچے۔','سستا'],
    ['🖊️','قلم','دباؤ نقاط۔','دستیاب'],
    ['📣','سیٹی','تین بار = خطرہ۔','سستی'],
  ],
  online:[
    ['مقام شیئر نہ کریں',''],
    ['پرائیویسی',''],
    ['بلاک کریں',''],
    ['سائبر کرائم','1930'],
  ],
},
ne: {
  name:'🇳🇵 नेपाली', pageTitle:'आत्मरक्षाका सुझावहरू',
  pageSub:'ज्ञान तपाईंको पहिलो हतियार हो।',
  warning:'सधैं याद राख्नुहोस्: तपाईंको सुरक्षा सर्वोपरि छ।',
  callLink:'112 मा कल गर्नुहोस् →',
  tabs:['जागरूकता','बचाव तरिकाहरू','भाग्ने तरिकाहरू','सुरक्षा उपकरणहरू','अनलाइन सुरक्षा'],
  ctaTitle:'अभ्यासले तयारी गराउँछ', ctaSub:'नियमित अभ्यास गर्नुहोस्।',
  ctaContacts:'आपतकालीन सम्पर्कहरू थप्नुहोस्', ctaTrip:'ट्रिप मोड प्रयास', ctaHelp:'महिला हेल्पलाइन: 1091',
  awareness:[
    ['अन्तर्मनलाई विश्वास','गलत लागेमा तुरुन्त जानुहोस्।'],
    ['सतर्क रहनुहोस्','टाउको माथि। फोन नगर्नुहोस्।'],
    ['बाटो जान्नुहोस्','निकास ढोका।'],
    ['आत्मविश्वास','उद्देश्यसहित हिँड्नुहोस्।'],
    ['कसैलाई बताउनुहोस्','कहाँ जाँदै हुनुहुन्छ।'],
    ['उज्यालो ठाउँ','अँध्यारो ठाउँ नजानुहोस्।'],
    ['फोन चार्ज','पावर ब्याङ्क राख्नुहोस्।'],
    ['दिनचर्या बदल्नुहोस्','एउटै बाटो नगर्नुहोस्।'],
  ],
  moves:[
    ['हत्केलाको प्रहार','easy','✋','नाक/घाँटीमा।','हत्केला अगाडि।'],
    ['कम्मरमा लात','easy','🦵','घुँडा माथि।','भाग्नुहोस्।'],
    ['कुइनोको प्रहार','easy','💪','अनुहारमा।',''],
    ['नाडी समातिएमा','easy','🤝','बुढी औंलातर्फ।','तान्नुहोस्।'],
    ['पछाडिबाट','medium','🐻','वजन घटाएर भाग्नुहोस्।',''],
    ['घाँटी समातिएमा','medium','🙏','हात उठाएर भाग्नुहोस्।',''],
  ],
  escape:[
    ['"आगो!" चिच्याउनुहोस्','मान्छेहरू आउँछन्।'],
    ['दूरी बनाउनुहोस्','भाग्नुहोस्।'],
    ['भिडतर्फ','उज्यालो ठाउँ।'],
    ['सब छोड्नुहोस्','जीवन मूल्यवान।'],
    ['आवाज','चिच्याउनुहोस्।'],
    ['आत्मविश्वास','देखाउनुहोस्।'],
  ],
  tools:[
    ['🔑','साँचो','हतियार।','सधैं'],
    ['💨','स्प्रे','आँखामा।','कानूनी'],
    ['📱','ShieldHer','प्यानिक।','तयार'],
    ['📢','अलार्म','ध्यान।','सस्तो'],
    ['🖊️','कलम','दबाब।','उपलब्ध'],
    ['📣','सिट्टी','तीन=संकट।','सस्तो'],
  ],
  online:[
    ['स्थान शेयर नगर्नुहोस्',''],
    ['गोपनीयता',''],
    ['ब्लक गर्नुहोस्',''],
    ['साइबर क्राइम','1930'],
  ],
},
zh: {
  name:'🇨🇳 中文', pageTitle:'自我防卫技巧',
  pageSub:'知识是你的第一件武器。',
  warning:'永远记住：你的安全是第一位的。如果可能，立即逃跑。',
  callLink:'拨打112 →',
  tabs:['安全意识','防卫动作','逃脱策略','安全工具','网络安全'],
  ctaTitle:'熟能生巧', ctaSub:'定期与可信赖的朋友练习。',
  ctaContacts:'添加紧急联系人', ctaTrip:'试用行程模式', ctaHelp:'妇女热线：1091',
  awareness:[
    ['相信你的直觉','感觉不对立即离开。'],
    ['保持警惕','抬头四处张望。避免用手机。'],
    ['了解出口','注意出口位置。'],
    ['自信地行走','有目的地行走。'],
    ['告诉别人计划','去哪里、什么时候回来。'],
    ['待在明亮的地方','避免黑暗偏僻的地方。'],
    ['保持手机电量','携带充电宝。'],
    ['改变日常路线','不要每天走同一条路。'],
  ],
  moves:[
    ['手掌击打','easy','✋','瞄准鼻子、下巴或喉咙。','手指向后，手掌根部向前推。'],
    ['腹股沟踢击','easy','🦵','用力将膝盖向上抬起。','然后立即跑开。'],
    ['肘部击打','easy','💪','肘部水平打向面部。','最坚硬的部位。'],
    ['手腕解脱','easy','🤝','向拇指方向旋转。','用力拉。'],
    ['熊抱解脱','medium','🐻','1) 降低重心 2) 踩脚 3) 跑开。',''],
    ['掐脖解脱','medium','🙏','1) 收下巴 2) 双臂插入 3) 跑开。',''],
  ],
  escape:[
    ['喊"着火了！"','人们反应更强烈。'],
    ['立即制造距离','任何反击后跑开。'],
    ['向人群跑','最繁忙明亮的地方。'],
    ['扔掉所有东西','没有物品比生命重要。'],
    ['使用你的声音','逃跑时不停大叫。'],
    ['假装自信','站直，进行眼神接触。'],
  ],
  tools:[
    ['🔑','手指间的钥匙','简易武器。','随时携带'],
    ['💨','防狼喷雾','瞄准眼睛。','合法'],
    ['📱','ShieldHer','恐慌按钮。','随时准备'],
    ['📢','个人报警器','引起注意。','低廉'],
    ['🖊️','钢笔','压迫穴位。','随时可得'],
    ['📣','哨子','三声=求救信号。','便宜有效'],
  ],
  online:[
    ['不要公开分享位置',''],
    ['隐私设置',''],
    ['举报和拉黑',''],
    ['网络犯罪热线','1930'],
  ],
},
};

// Current language
let currentLang = 'en';



function changeLang(code, el) {
  currentLang = code;
  const t = T[code];

  // Update active button
  document.querySelectorAll('.lang-btn').forEach(b => b.classList.remove('active'));
  if(el) el.classList.add('active');

  // Update page texts
  document.getElementById('pageTitle').textContent = t.pageTitle;
  document.getElementById('pageSub').textContent = t.pageSub;
  document.getElementById('warningText').innerHTML = t.warning +
    ' <a href="tel:112" style="color:var(--red);font-weight:700;margin-left:8px">' + t.callLink + '</a>';
  document.getElementById('ctaTitle').textContent = t.ctaTitle;
  document.getElementById('ctaSub').textContent = t.ctaSub;
  document.getElementById('ctaContacts').textContent = t.ctaContacts;
  document.getElementById('ctaTrip').textContent = t.ctaTrip;
  document.getElementById('ctaHelp').textContent = t.ctaHelp;

  // Update tab labels
  const tabIds = ['awareness','moves','escape','tools','online'];
  tabIds.forEach((id, i) => {
    document.querySelector('#tab-' + id + ' .tab-label').textContent = t.tabs[i];
  });

  // RTL support for Urdu
  document.body.style.direction = (code === 'ur') ? 'rtl' : 'ltr';

  // Re-render active section
  const activeTab = document.querySelector('.cat-btn.active');
  const activeCat = activeTab ? activeTab.id.replace('tab-','') : 'awareness';
  renderSection(activeCat);
}

function renderSection(cat) {
  const t = T[currentLang];
  const el = document.getElementById('cat-' + cat);
  if (!el) return;

  let html = '';

  if (cat === 'awareness') {
    html = '<h2 style="margin-bottom:20px">👁️ ' + t.tabs[0] + '</h2>';
    t.awareness.forEach((tip, i) => {
      html += `<div class="card tip-card" style="margin-bottom:14px">
        <div class="flex-center" style="align-items:flex-start">
          <div class="tip-number">${i+1}</div>
          <div><strong style="font-size:16px">${tip[0]}</strong>
          <p style="margin-top:4px;font-size:14px">${tip[1]}</p></div>
        </div></div>`;
    });
  }
  else if (cat === 'moves') {
    html = '<h2 style="margin-bottom:8px">🥊 ' + t.tabs[1] + '</h2><p style="margin-bottom:20px;font-size:14px">Click to see steps.</p>';
    t.moves.forEach(m => {
      html += `<div class="move-card" onclick="this.classList.toggle('open')">
        <div class="flex-between">
          <div class="flex-center">
            <span style="font-size:28px">${m[2]}</span>
            <div><div style="font-weight:700;font-size:15px">${m[0]}</div>
            <div style="font-size:13px;color:var(--text3)">${m[3]}</div></div>
          </div>
          <span class="dl-${m[1]}">${m[1]}</span>
        </div>
        <div class="move-details">${m[4]}</div>
      </div>`;
    });
  }
  else if (cat === 'escape') {
    html = '<h2 style="margin-bottom:20px">🏃 ' + t.tabs[2] + '</h2>';
    t.escape.forEach((tip, i) => {
      html += `<div class="card tip-card" style="margin-bottom:14px">
        <div class="flex-center" style="align-items:flex-start">
          <div class="tip-number">${i+1}</div>
          <div><strong style="font-size:16px">${tip[0]}</strong>
          <p style="margin-top:4px;font-size:14px">${tip[1]}</p></div>
        </div></div>`;
    });
  }
  else if (cat === 'tools') {
    html = '<h2 style="margin-bottom:20px">🔧 ' + t.tabs[3] + '</h2><div class="card-grid">';
    t.tools.forEach(tool => {
      html += `<div class="card card-hover" style="text-align:center;padding:24px 16px">
        <div style="font-size:40px;margin-bottom:12px">${tool[0]}</div>
        <strong style="font-size:15px">${tool[1]}</strong>
        <p style="font-size:13px;margin-top:8px">${tool[2]}</p>
        <span class="badge badge-success" style="margin-top:10px">${tool[3]}</span>
      </div>`;
    });
    html += '</div>';
  }
  else if (cat === 'online') {
    html = '<h2 style="margin-bottom:20px">💻 ' + t.tabs[4] + '</h2>';
    t.online.forEach((tip, i) => {
      html += `<div class="card tip-card" style="margin-bottom:14px">
        <div class="flex-center" style="align-items:flex-start">
          <div class="tip-number">${i+1}</div>
          <div><strong style="font-size:16px">${tip[0]}</strong>
          <p style="margin-top:4px;font-size:14px">${tip[1]}</p></div>
        </div></div>`;
    });
  }

  el.innerHTML = html;
}

function showCat(cat, btn) {
  document.querySelectorAll('.tip-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('cat-' + cat).classList.add('active');
  btn.classList.add('active');
  renderSection(cat);
}

// Initial render
renderSection('awareness');
</script>

<?php include '../includes/footer.php'; ?>
