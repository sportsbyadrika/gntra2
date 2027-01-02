<?php
$host = setting('host_name');
$designation = setting('host_designation');
$contact = setting('host_contact');
$byEn = $host === '' ? 'the site administrator' : $host . ($designation !== '' ? ', ' . $designation : '');
$byMl = $host === '' ? 'സൈറ്റ് അഡ്മിനിസ്ട്രേറ്റർ' : $host . ($designation !== '' ? ', ' . $designation : '');
?>
<div class="grid items-start gap-5 md:grid-cols-5">
    <section class="card p-6 md:col-span-2">
        <h1 class="text-lg font-semibold">Sign in</h1>
        <p class="mt-1 text-sm text-slate-500">For authorised team leads and officials only.</p>
        <?php if ($error !== ''): ?><p class="notice-error mt-4" role="alert"><?= e($error) ?></p><?php endif ?>
        <form method="post" action="<?= e(url('/login')) ?>" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="label" for="email">Email</label>
                <input class="field" id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="field" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-full justify-center py-2.5">Sign in</button>
        </form>
        <p class="mt-4 text-xs text-slate-500">Forgot your password? Ask the administrator to reset it.</p>
    </section>

    <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm leading-relaxed text-slate-700 md:col-span-3" aria-label="Disclaimer">
        <h2 class="flex items-center gap-2 font-semibold text-amber-900"><?= icon('alert') ?>Disclaimer</h2>
        <div class="mt-2 space-y-2">
            <p>This is <strong>not an official website</strong> of Information Kerala Mission or K-SMART. It is hosted personally by <?= e($byEn) ?>, only to collect performance evaluation details and written exam scores from authorised team leads and officials.</p>
            <p>The information here is confidential. Use only your own login, and do not share your password, screenshots or any evaluation details with others. <strong>Do not enter your official K-SMART or office password here.</strong></p>
            <p>Sign-ins and submissions are recorded. If you received this link by mistake, please close the page.<?php if ($contact !== ''): ?> For any doubt, contact <?= e($contact) ?>.<?php endif ?></p>
        </div>
        <div class="mt-4 space-y-2 border-t border-amber-200 pt-4" lang="ml">
            <h2 class="font-semibold text-amber-900">അറിയിപ്പ്</h2>
            <p>ഇത് ഇൻഫർമേഷൻ കേരള മിഷന്റെയോ കെ-സ്മാർട്ടിന്റെയോ <strong>ഔദ്യോഗിക വെബ്സൈറ്റ് അല്ല</strong>. ചുമതലപ്പെടുത്തിയ ടീം ലീഡുമാരിൽ നിന്നും ഉദ്യോഗസ്ഥരിൽ നിന്നും പ്രവർത്തന വിലയിരുത്തൽ വിവരങ്ങളും എഴുത്തുപരീക്ഷയുടെ മാർക്കും ശേഖരിക്കാൻ മാത്രമായി <?= e($byMl) ?> വ്യക്തിപരമായി ഹോസ്റ്റ് ചെയ്യുന്നതാണ് ഇത്.</p>
            <p>ഇതിലെ വിവരങ്ങൾ രഹസ്യമാണ്. സ്വന്തം ലോഗിൻ മാത്രം ഉപയോഗിക്കുക. പാസ്‌വേഡോ സ്ക്രീൻഷോട്ടോ വിലയിരുത്തൽ വിവരങ്ങളോ മറ്റാരുമായും പങ്കുവയ്ക്കരുത്. <strong>ഔദ്യോഗിക കെ-സ്മാർട്ട് പാസ്‌വേഡോ ഓഫീസ് പാസ്‌വേഡോ ഇവിടെ നൽകരുത്.</strong></p>
            <p>ലോഗിനും സമർപ്പണവും രേഖപ്പെടുത്തും. ഈ ലിങ്ക് അബദ്ധത്തിൽ ലഭിച്ചതാണെങ്കിൽ പേജ് അടയ്ക്കുക.<?php if ($contact !== ''): ?> സംശയങ്ങൾക്ക് ബന്ധപ്പെടുക: <?= e($contact) ?>.<?php endif ?></p>
        </div>
    </section>
</div>
