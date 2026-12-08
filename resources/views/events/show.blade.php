<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $event->name }} - IdenTix</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- WAGO Payment ID checkout uses redirection, no client-side SDK injection is required -->
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
        [x-cloak] { display: none !important; }
        .terms-content { font-size: 0.95rem; line-height: 1.75; }
        .terms-content h1 { font-size: 1.4rem; line-height: 1.25; font-weight: 800; color: #0f172a; margin: 0 0 1rem; }
        .terms-content h2 { font-size: 1.15rem; line-height: 1.35; font-weight: 800; color: #0f172a; margin: 1.25rem 0 0.5rem; }
        .terms-content p, .terms-content div { margin-bottom: 0.75rem; }
        .terms-content ul { list-style-type: disc; list-style-position: outside; padding-left: 1.5rem; margin: 0.75rem 0 1rem; }
        .terms-content ol { list-style-type: decimal; list-style-position: outside; padding-left: 1.5rem; margin: 0.75rem 0 1rem; }
        .terms-content li { display: list-item; margin-bottom: 0.35rem; padding-left: 0.25rem; }
        .terms-content li > ul { list-style-type: circle; margin-top: 0.35rem; }
        .terms-content li > ol { list-style-type: lower-alpha; margin-top: 0.35rem; }
        .terms-content b, .terms-content strong { font-weight: 800; }
        .terms-content em, .terms-content i { font-style: italic; }
        .terms-content u { text-decoration: underline; }
        .terms-content blockquote { border-left: 4px solid #cbd5e1; padding-left: 1rem; color: #475569; font-style: italic; margin: 1rem 0; }
        .terms-content a { color: #2563eb; font-weight: 700; text-decoration: underline; }
        .terms-content *:last-child { margin-bottom: 0; }
        
        button[type="submit"] {
            background-color: #f97316 !important;
            color: #000000 !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.05em !important;
            transition: all 0.2s !important;
        }
        button[type="submit"]:hover {
            background-color: #ea580c !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.3) !important;
        }

        /* Global Orange Theme Overrides */
        .bg-orange-600, .bg-orange-500, .bg-orange-400 {
            background-color: #f97316 !important;
            color: #000000 !important;
        }
        
        .bg-orange-600 *, .bg-orange-500 *, .bg-orange-400 * {
            color: #000000 !important;
        }

        .bg-orange-600:hover, .bg-orange-500:hover, .bg-orange-400:hover {
            background-color: #ea580c !important;
        }

        /* Gender radio custom style */
        .gender-option input[type="radio"]:checked + label {
            border-color: #3b82f6;
            background-color: #eff6ff;
            color: #1d4ed8;
        }
        .gender-option input[type="radio"]:checked + label .gender-dot {
            background-color: #3b82f6;
        }
    </style>
    <meta name="wago-verification" content="WAGO-1BE5FB2B">
@php
    $emailSetting = $globalEmailEnabled ?? \App\Models\Setting::where('key', 'global_email_notifications_enabled')->value('value');
    $isEmailNotifEnabled = $emailSetting === null || ($emailSetting !== '0' && $emailSetting !== false);

    $waSetting = $globalWaEnabled ?? \App\Models\Setting::where('key', 'global_wa_notifications_enabled')->value('value');
    $isWaNotifEnabled = $waSetting === null || ($waSetting !== '0' && $waSetting !== false);
@endphp
</head>
<body class="text-slate-800" :class="{ 'overflow-hidden': isFreeEvent && !invitationUnlocked }" x-data="{
    isEventFinished: {{ $event->status === 'finished' ? 'true' : 'false' }},
    isFreeEvent: {{ $event->is_free ? 'true' : 'false' }},
    invitationUnlocked: {{ ($invitationVerified ?? (!$event->is_free)) ? 'true' : 'false' }},
    invitationCodeInput: '',
    invitationError: '',
    isVerifyingInvitation: false,
    async verifyInvitationCode() {
        this.invitationError = '';
        const code = (this.invitationCodeInput || '').trim();
        if (!code) {
            this.invitationError = 'Silakan masukkan invitation code terlebih dahulu.';
            return;
        }
        this.isVerifyingInvitation = true;
        try {
            const response = await fetch('{{ route("events.verify-invitation", $event->slug) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ invitation_code: code })
            });
            const data = await response.json();
            if (response.ok && data.success) {
                this.invitationUnlocked = true;
            } else {
                this.invitationError = data.message || 'Invitation code tidak valid.';
            }
        } catch (e) {
            this.invitationError = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
        } finally {
            this.isVerifyingInvitation = false;
        }
    },
    attendeeGenderType: '{{ $event->getAttendeeGenderSetting() }}',
    umrohQuestionEnabled: {{ $event->umroh_question_enabled ? 'true' : 'false' }},
    customFields: @js($event->getCustomFields()),
    customAnswers: {},
    proofs: @js($event->getRegistrationProofs()),
    step: 1,
    selectedCategory: null,
    quantity: 0,
    nik: '',
    name: '',
    phone: '',
    mainPhoneCountryCode: '+62',
    mainPhoneRaw: '',
    todayDate: '{{ date('Y-m-d') }}',
    countryCodes: [
        { code: '+62', flag: '🇮🇩', name: 'ID (+62)' },
        { code: '+60', flag: '🇲🇾', name: 'MY (+60)' },
        { code: '+65', flag: '🇸🇬', name: 'SG (+65)' },
        { code: '+966', flag: '🇸🇦', name: 'SA (+966)' },
        { code: '+673', flag: '🇧🇳', name: 'BN (+673)' },
        { code: '+61', flag: '🇦🇺', name: 'AU (+61)' },
        { code: '+1', flag: '🇺🇸', name: 'US (+1)' },
        { code: '+44', flag: '🇬🇧', name: 'GB (+44)' },
        { code: '+81', flag: '🇯🇵', name: 'JP (+81)' },
        { code: '+82', flag: '🇰🇷', name: 'KR (+82)' },
        { code: '+886', flag: '🇹🇼', name: 'TW (+886)' },
        { code: '+852', flag: '🇭🇰', name: 'HK (+852)' },
        { code: '+66', flag: '🇹🇭', name: 'TH (+66)' },
        { code: '+63', flag: '🇵🇭', name: 'PH (+63)' },
        { code: '+971', flag: '🇦🇪', name: 'AE (+971)' },
        { code: '+974', flag: '🇶🇦', name: 'QA (+974)' },
        { code: '+90', flag: '🇹🇷', name: 'TR (+90)' },
        { code: '+20', flag: '🇪🇬', name: 'EG (+20)' },
        { code: '+49', flag: '🇩🇪', name: 'DE (+49)' },
        { code: '+31', flag: '🇳🇱', name: 'NL (+31)' },
    ],
    isPhoneField(field) {
        if (!field) return false;
        if (field.type === 'phone') return true;
        const label = (field.label || '').toLowerCase();
        return /(?:no|nomor)?\s*(?:hp|handphone|wa|whatsapp|telepon|telp|phone|kontak)/i.test(label);
    },
    isDateField(field) {
        if (!field) return false;
        if (field.type === 'date') return true;
        const label = (field.label || '').toLowerCase();
        return /(?:tgl|tanggal|lahir|birth|dob)/i.test(label);
    },
    isBirthDateField(field) {
        if (!field) return false;
        const label = (field.label || '').toLowerCase();
        return /(?:lahir|birth|dob)/i.test(label);
    },
    updateMainPhone() {
        let clean = (this.mainPhoneRaw || '').toString().replace(/\D/g, '');
        const ccDigits = this.mainPhoneCountryCode.replace(/\D/g, '');
        if (clean.startsWith(ccDigits)) {
            clean = clean.substring(ccDigits.length);
        } else if (clean.startsWith('0')) {
            clean = clean.substring(1);
        }
        this.mainPhoneRaw = clean;
        this.phone = clean ? (this.mainPhoneCountryCode + clean) : '';
    },
    parsePhone(val) {
        val = (val || '').toString().trim();
        if (!val) return { cc: '+62', num: '' };
        for (const c of this.countryCodes) {
            if (val.startsWith(c.code)) {
                let num = val.substring(c.code.length).replace(/\D/g, '');
                if (num.startsWith('0')) num = num.substring(1);
                return { cc: c.code, num: num };
            }
        }
        let num = val.replace(/\D/g, '');
        if (num.startsWith('0')) num = num.substring(1);
        return { cc: '+62', num: num };
    },
    email: '',
    uploadedProofs: {},
    maxProofFileSize: 1048576,
    attendees: [],
    currentAttendee: 0,
    paymentMethod: 'qris',
    notifWA: {{ $isWaNotifEnabled ? 'true' : 'false' }},
    notifEmail: {{ $isEmailNotifEnabled ? 'true' : 'false' }},
    lang: '{{ app()->getLocale() === 'en' ? 'en' : 'id' }}',
    showModalSK: false,
    agreedTerms1: false,
    agreedTerms2: false,
    promoCode: '',
    discount: 0,
    appliedPromoId: null,
    promoMessage: '',
    promoStatus: null,
    isSubmitting: false,
    registrationSuccess: false,
    formTouched: false,
    
    get subtotalTickets() {
        if (!this.selectedCategory || !this.quantity) return 0;
        return Number(this.selectedCategory.price) * this.quantity;
    },

    get subtotalServiceFee() {
        if (!this.selectedCategory || !this.quantity) return 0;
        return Number(this.selectedCategory.service_fee || 0) * this.quantity;
    },

    get total() {
        if (!this.selectedCategory || !this.quantity) return 0;
        let subtotal = (Number(this.selectedCategory.price) + Number(this.selectedCategory.service_fee || 0)) * this.quantity;
        return Math.max(0, subtotal - this.discount);
    },
    
    selectTicket(cat, qty) {
        if (this.isEventFinished) {
            this.selectedCategory = null;
            this.quantity = 0;
            return;
        }
        let q = parseInt(qty);
        if (q > 0) {
            this.selectedCategory = cat;
            this.quantity = q;
        } else {
            if (this.selectedCategory && this.selectedCategory.id === cat.id) {
                this.selectedCategory = null;
                this.quantity = 0;
            }
        }
        if (this.appliedPromoId && this.promoCode) {
            this.applyPromo();
        } else {
            this.discount = 0;
            this.promoMessage = '';
            this.appliedPromoId = null;
            this.promoStatus = null;
        }
    },

    async applyPromo() {
        if (!this.promoCode || !this.selectedCategory) {
            this.promoMessage = this.lang === 'id' ? 'Pilih tiket dulu.' : 'Select ticket first.';
            this.promoStatus = 'error';
            return;
        }
        try {
            const amount = this.selectedCategory.price * this.quantity;
            const response = await fetch(`/promo/validate?code=${encodeURIComponent(this.promoCode)}&event_id={{ $event->id }}&amount=${amount}&quantity=${this.quantity}`);
            const data = await response.json();
            
            if (data.success) {
                this.discount = data.discount;
                this.appliedPromoId = data.promo_id;
                this.promoMessage = data.message;
                this.promoStatus = 'success';
            } else {
                this.discount = 0;
                this.appliedPromoId = null;
                this.promoMessage = data.message;
                this.promoStatus = 'error';
            }
        } catch (e) {
            this.promoMessage = 'Gagal validasi promo.';
            this.promoStatus = 'error';
        }
    },

    handleProofUpload(proofId, event) {
        const file = event.target.files[0] || null;
        if (!file) {
            delete this.uploadedProofs[proofId];
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            alert('File bukti wajib JPG atau PNG.');
            event.target.value = '';
            delete this.uploadedProofs[proofId];
            return;
        }

        if (file.size > this.maxProofFileSize) {
            alert('Ukuran file bukti maksimal 1 MB per gambar.');
            event.target.value = '';
            delete this.uploadedProofs[proofId];
            return;
        }

        this.uploadedProofs[proofId] = file;
    },

    goToStep2() {
        if (this.isEventFinished) {
            alert(this.lang === 'id' ? 'Acara telah selesai (Finished). Pendaftaran dan pembelian tiket ditutup.' : 'Event has finished. Ticket sales and registration are closed.');
            return;
        }
        if (!this.selectedCategory || this.quantity === 0) {
            alert(this.lang === 'id' ? 'Silakan pilih tiket.' : 'Please select ticket.');
            return;
        }
        if (this.isFreeEvent) {
            if (!this.phone) {
                alert(this.lang === 'id' ? 'Silakan masukkan nomor WhatsApp.' : 'Please enter WhatsApp number.');
                return;
            }
            this.attendees = Array.from({length: this.quantity}, () => {
                const defaultAnswers = {};
                if (Array.isArray(this.customFields)) {
                    this.customFields.forEach(f => {
                        defaultAnswers[f.id] = '';
                    });
                }
                return {
                    name: '',
                    gender: '',
                    umroh_answer: '',
                    custom_answers: defaultAnswers
                };
            });
            this.currentAttendee = 0;
        } else {
            if (this.customFields.length === 0) {
                if (this.nik.length < 16) {
                    alert(this.lang === 'id' ? 'NIK harus 16 digit.' : 'NIK must be 16 digits.');
                    return;
                }

                if (this.selectedCategory.nik_restriction) {
                    const allowed = this.selectedCategory.nik_restriction.split(',').map(p => p.trim());
                    if (!allowed.some(p => this.nik.startsWith(p))) {
                        alert(this.selectedCategory.nik_restriction_message || 'NIK tidak diizinkan.');
                        return;
                    }
                }
            }
        }
        this.step = 2;
    },

    async submitFreeRegistration() {
        if (this.isEventFinished) {
            alert(this.lang === 'id' ? 'Acara telah selesai (Finished). Pendaftaran ditutup.' : 'Event has finished. Registration is closed.');
            return;
        }
        this.formTouched = true;
        if (!this.selectedCategory) return;
        if (!this.phone) { return; }
        if (!this.email) { return; }
        const missingProof = this.proofs.some(p => p.is_required && !this.uploadedProofs[p.id]);
        if (missingProof) { return; }

        const invalid = this.attendees.some((a) => {
            if (!a.name) return true;
            if (this.attendeeGenderType !== 'disabled' && !a.gender) return true;
            if (Array.isArray(this.customFields)) {
                for (const f of this.customFields) {
                    if (f.is_required) {
                        const ans = (a.custom_answers?.[f.id] ?? '').toString().trim();
                        if (!ans) return true;
                    }
                }
            }
            return false;
        });

        if (invalid) {
            const firstIdx = this.attendees.findIndex((a) => {
                if (!a.name) return true;
                if (this.attendeeGenderType !== 'disabled' && !a.gender) return true;
                if (Array.isArray(this.customFields)) {
                    for (const f of this.customFields) {
                        if (f.is_required) {
                            const ans = (a.custom_answers?.[f.id] ?? '').toString().trim();
                            if (!ans) return true;
                        }
                    }
                }
                return false;
            });
            if (firstIdx !== -1) this.currentAttendee = firstIdx;
            return;
        }

        // Keep umroh_answer synced with first custom field for backwards compatibility
        this.attendees.forEach(a => {
            if (Array.isArray(this.customFields) && this.customFields.length > 0) {
                const firstId = this.customFields[0].id;
                a.umroh_answer = a.custom_answers?.[firstId] || a.umroh_answer || '';
            }
        });

        this.isSubmitting = true;
        try {
            const formData = new FormData();
            formData.append('ticket_category_id', this.selectedCategory.id);
            formData.append('quantity', this.quantity);
            formData.append('phone', this.phone);
            formData.append('email', this.email);
            for (const [proofId, file] of Object.entries(this.uploadedProofs)) {
                formData.append('proofs[' + proofId + ']', file);
            }
            formData.append('attendees', JSON.stringify(this.attendees));

            const response = await fetch('{{ route('checkout.process', $event->slug) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const data = await response.json();
            if (data.success) {
                // Redirect ke halaman success dengan popup modal
                window.location.href = `{{ url('/checkout/success') }}/${data.reference_no}`;
            } else {
                alert(data.message || 'Gagal memproses pendaftaran.');
            }
        } catch (e) {
            console.error(e);
            alert('Kesalahan Sistem: ' + e.message);
        } finally {
            this.isSubmitting = false;
        }
    },

    async submitBooking() {
        if (this.isEventFinished) {
            alert(this.lang === 'id' ? 'Acara telah selesai (Finished). Penjualan tiket ditutup.' : 'Event has finished. Ticket sales are closed.');
            return;
        }
        if (!this.selectedCategory) return;

        // Validasi persetujuan syarat dan ketentuan
        if (!this.agreedTerms1 || !this.agreedTerms2) {
            alert('Mohon centang persetujuan Persyaratan dan Ketentuan sebelum melanjutkan.');
            return;
        }

        // Validasi pertanyaan custom untuk event berbayar
        if (Array.isArray(this.customFields) && this.customFields.length > 0) {
            for (const f of this.customFields) {
                if (f.is_required) {
                    const ans = (this.customAnswers[f.id] ?? '').toString().trim();
                    if (!ans) {
                        alert((f.label || 'Pertanyaan') + ' wajib diisi.');
                        return;
                    }
                }
            }
        }

        // Auto-map custom field answers to name, email, phone, nik
        let mappedName = this.name;
        let mappedEmail = this.email;
        let mappedPhone = this.phone;
        let mappedNik = this.nik;

        if (Array.isArray(this.customFields) && this.customFields.length > 0) {
            for (const f of this.customFields) {
                const label = (f.label || '').toLowerCase();
                const val = (this.customAnswers[f.id] ?? '').toString().trim();
                if (!val) continue;

                if (!mappedName && (/nama|name/i.test(label) || f.type === 'name')) {
                    mappedName = val;
                }
                if (!mappedEmail && (/email|surel/i.test(label) || f.type === 'email' || val.includes('@'))) {
                    mappedEmail = val;
                }
                if (!mappedPhone && (/wa|whatsapp|hp|phone|telepon|telp|kontak/i.test(label) || f.type === 'phone')) {
                    mappedPhone = val;
                }
                if (!mappedNik && (/nik|ktp|identitas|kartu/i.test(label))) {
                    mappedNik = val;
                }
            }

            if (!mappedName) {
                const firstVal = Object.values(this.customAnswers).find(v => (v ?? '').toString().trim() !== '');
                mappedName = firstVal ? firstVal.toString().trim() : 'Peserta';
            }
            if (!mappedEmail) {
                mappedEmail = 'peserta_' + Math.random().toString(36).substring(2, 8) + '@identix.id';
            }
            if (!mappedPhone) {
                mappedPhone = '080000000000';
            }
        }

        this.isSubmitting = true;
        try {
            const firstAnswer = (Array.isArray(this.customFields) && this.customFields.length > 0)
                ? (this.customAnswers[this.customFields[0].id] || '')
                : '';

            const response = await fetch('{{ route('checkout.process', $event->slug) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    ticket_category_id: this.selectedCategory.id,
                    quantity: this.quantity,
                    nik: mappedNik || this.nik,
                    name: mappedName || this.name,
                    phone: mappedPhone || this.phone,
                    email: mappedEmail || this.email,
                    promo_code_id: this.appliedPromoId,
                    discount_amount: this.discount,
                    notif_wa: this.notifWA,
                    notif_email: this.notifEmail,
                    custom_answers: this.customAnswers,
                    custom_question_answer: firstAnswer
                })
            });

            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Server error (Non-JSON response)');
            }

            const data = await response.json();
            if (data.success && data.redirect_url) {
                window.location.href = data.redirect_url;
            } else {
                alert(data.message || 'Gagal memproses pesanan.');
            }
        } catch (e) {
            console.error(e);
            alert('Kesalahan Sistem: ' + e.message);
        } finally {
            this.isSubmitting = false;
        }
    }
}">
    @php
        $dayNamesId = [
            'Sunday' => 'Ahad',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $monthNamesId = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $startDate = $event->event_start_date;
        $endDate = $event->event_end_date;

        $dateLabelId = $dayNamesId[$startDate->englishDayOfWeek] . ', ' . $startDate->format('d') . ' ' . $monthNamesId[(int) $startDate->format('n')] . ' ' . $startDate->format('Y');
        $dateLabelEn = $startDate->format('l, d F Y');

        $startTimeLabel = $startDate->format('H.i');
        $endTimeLabel = $endDate ? $endDate->format('H.i') : null;
        $timeRangeLabel = $endTimeLabel ? $startTimeLabel . ' WIB - ' . $endTimeLabel . ' WIB' : $startTimeLabel . ' WIB';

        $venueLabelId = trim(collect([$event->venue, $event->city])->filter()->implode(', '));
        $venueLabelEn = $venueLabelId;

        $descriptionHtml = trim((string) $event->description);
        $recommendedImageSize = '1200 x 600 px';
        $eventBannerImg = asset('images/concert.webp');
        if ($event->background_image) {
            if (str_starts_with($event->background_image, 'http')) {
                if (str_contains($event->background_image, 'unsplash.com')) {
                    $eventBannerImg = preg_replace('/(\?.*)?$/', '?auto=format&fit=crop&w=800&q=75', $event->background_image);
                } else {
                    $eventBannerImg = $event->background_image;
                }
            } else {
                $webpCandidate = preg_replace('/\.(png|jpe?g)$/i', '.webp', $event->background_image);
                if (file_exists(public_path('storage/' . $webpCandidate))) {
                    $eventBannerImg = asset('storage/' . $webpCandidate);
                } else {
                    $eventBannerImg = asset('storage/' . $event->background_image);
                }
            }
        }
    @endphp

    <div class="min-h-screen pb-20">
        @if(session('error') || request('status') === 'cancelled' || request('status') === 'cancel')
            <div class="max-w-6xl mx-auto px-4 pt-4">
                <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-center justify-between gap-3 text-rose-800 text-sm font-bold shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-rose-100 flex items-center justify-center shrink-0 text-rose-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <span>{{ session('error') ?? 'Pembayaran dibatalkan atau belum selesai. Silakan ulangi pemesanan tiket Anda.' }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Header / Banner Section -->
        <div class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto p-4 lg:p-8">
                <div class="flex flex-col lg:flex-row gap-8 items-start">
                    <div class="w-full lg:w-1/3 shrink-0 relative group rounded-3xl overflow-hidden shadow-2xl shadow-slate-900/10 bg-slate-950 aspect-[2/1] sm:aspect-[16/10] flex items-center justify-center">
                        <!-- Ambient blurred backdrop -->
                        <img src="{{ $eventBannerImg }}" 
                            onerror="this.onerror=null;this.src='{{ asset('images/concert.webp') }}'"
                            alt="" aria-hidden="true"
                            class="absolute inset-0 w-full h-full object-cover blur-xl scale-110 opacity-60 brightness-75 pointer-events-none">
                        
                        <!-- Main uncropped image -->
                        <img src="{{ $eventBannerImg }}" 
                            onerror="this.onerror=null;this.src='{{ asset('images/concert.webp') }}'"
                            width="600" height="300"
                            fetchpriority="high" decoding="async"
                            class="relative z-10 max-h-full max-w-full w-auto h-auto object-contain transition duration-500 group-hover:scale-105 drop-shadow-xl" alt="{{ $event->name }}">
                       
                        
                        <div class="absolute top-4 left-4 flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 bg-slate-900/85 backdrop-blur-md text-white text-[10px] font-black rounded-lg shadow-lg flex items-center gap-1.5 border border-white/10">
                                <span>{{ $event->type_icon }}</span>
                                <span>{{ $event->type_label }}</span>
                            </span>
                            @if($event->is_free)
                                <span class="px-3 py-1 bg-emerald-500 text-white text-[10px] font-black rounded-lg shadow-lg flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    GRATIS
                                </span>
                            @else
                                <span class="px-3 py-1 bg-emerald-500 text-white text-[10px] font-black rounded-lg shadow-lg flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M17.707 9.293l-5-5a1 1 0 00-1.414 1.414L14.586 9H3a1 1 0 100 2h11.586l-3.293 3.293a1 1 0 001.414 1.414l5-5a1 1 0 000-1.414z"/></svg>
                                    PROMO AVAILABLE
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex-1 space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                <span>{{ $event->type_icon }}</span>
                                <span>{{ $event->type_label }}</span>
                            </span>
                        </div>
                        <div class="flex justify-between items-start">
                            <h1 class="text-2xl lg:text-3xl font-black text-slate-900 font-outfit">{{ $event->name }}</h1>
                            <div class="flex gap-2">
                                <button @click="lang = 'id'" :class="lang === 'id' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-400'" class="px-2 py-1 rounded text-[10px] font-bold border border-slate-200 transition-all">ID</button>
                                <button @click="lang = 'en'" :class="lang === 'en' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-400'" class="px-2 py-1 rounded text-[10px] font-bold border border-slate-200 transition-all">EN</button>
                            </div>
                        </div>
                        
                        @if($event->is_free)
                            <div class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-50 border border-emerald-200 rounded-xl">
                                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="text-sm font-black text-emerald-700 uppercase tracking-wide">Registrasikan Dirimu Dan Dapatkan E-Vouchermu!</span>
                            </div>
                        @endif

                        <div class="space-y-3 text-slate-700">
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <div class="space-y-1">
                                    <div class="text-lg font-black leading-tight">
                                        <span x-show="lang === 'id'">{{ $dateLabelId }}</span>
                                        <span x-show="lang === 'en'">{{ $dateLabelEn }}</span>
                                    </div>
                                    <div class="text-base font-black leading-tight">{{ $timeRangeLabel }}</div>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                <div class="space-y-1">
                                    <div class="text-lg font-black leading-tight">
                                        <span x-show="lang === 'id'">{{ $venueLabelId }}</span>
                                        <span x-show="lang === 'en'">{{ $venueLabelEn }}</span>
                                    </div>
                                    @if($event->google_maps_url)
                                        <a href="{{ $event->google_maps_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-sm font-black text-blue-600 hover:text-blue-700 hover:underline">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 010 5.656m-3.656-9.9a9 9 0 0112.728 12.728l-7.071 7.071a1 1 0 01-1.414 0l-7.071-7.071A9 9 0 0110.172 5.93z" /></svg>
                                            <span x-show="lang === 'id'">Buka di Google Maps</span>
                                            <span x-show="lang === 'en'">Open in Google Maps</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="pt-4" x-data="{ expanded: false }">
                            <h3 class="font-bold text-slate-900 mb-2" x-text="lang === 'id' ? 'Deskripsi' : 'Description'"></h3>
                            @if($descriptionHtml !== '')
                                <div class="text-sm text-slate-600 leading-relaxed trix-content" x-show="expanded">
                                    {!! $descriptionHtml !!}
                                </div>
                                <div class="text-sm text-slate-600 leading-relaxed" x-show="!expanded">
                                    {{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($descriptionHtml), ENT_QUOTES, 'UTF-8')), 220) }}
                                </div>
                                <button @click="expanded = !expanded" class="text-blue-600 text-sm font-bold mt-1 hover:underline">
                                    <span x-show="!expanded" x-text="lang === 'id' ? 'Selengkapnya...' : 'Read More...'"></span>
                                    <span x-show="expanded" x-text="lang === 'id' ? 'Tutup' : 'Close'"></span>
                                </button>
                            @else
                                <div class="text-sm text-slate-400 italic" x-text="lang === 'id' ? 'Deskripsi belum tersedia.' : 'Description is not available yet.'"></div>
                            @endif
                        </div>

                        @if($event->tenant)
                            <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-slate-900 border border-slate-800 p-1.5 flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                                        @if($event->tenant->logo)
                                            <img src="{{ str_starts_with($event->tenant->logo, 'http') ? $event->tenant->logo : asset('storage/' . $event->tenant->logo) }}" 
                                                 alt="{{ $event->tenant->name }}" 
                                                 class="w-full h-full object-contain drop-shadow-sm">
                                        @else
                                            <span class="font-bold text-xs text-orange-400 font-outfit">{{ strtoupper(substr($event->tenant->name, 0, 2)) }}</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-slate-400 font-medium block">Penyelenggara</span>
                                        <span class="text-xs font-bold text-slate-800">{{ $event->tenant->name }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('tenant.events', $event->tenant->slug) }}" class="text-xs font-bold text-orange-600 hover:text-orange-700 hover:underline inline-flex items-center gap-1">
                                    <span>Lihat Semua Event</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="max-w-6xl mx-auto px-4 lg:px-8 py-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- Ticket List Section -->
                <div class="lg:col-span-2 space-y-6">
                    <div class="flex items-center justify-center border-b border-blue-500 mb-6">
                        <button class="px-8 py-3 text-blue-600 font-bold border-b-4 border-blue-600">
                            {{ $event->is_free ? 'Kategori Peserta' : 'Tiket' }}
                        </button>
                    </div>

                    @if($event->status === 'finished')
                        <div class="p-5 rounded-2xl bg-amber-50 border border-amber-200/90 flex items-start gap-3.5 shadow-xs">
                            <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-sm md:text-base font-extrabold text-amber-950 flex items-center gap-1.5">
                                    <span>🏁</span>
                                    <span>Acara Ini Telah Selesai (Finished)</span>
                                </h4>
                                <p class="text-xs md:text-sm text-amber-900 leading-relaxed">
                                    Pemesanan tiket dan pendaftaran peserta untuk acara ini telah ditutup. Informasi acara tetap dapat Anda lihat sebagai arsip dokumentasi.
                                </p>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-4">
                        @foreach($event->ticketCategories as $category)
                            <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm transition hover:shadow-md">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="font-bold text-lg text-slate-900">{{ $category->name }}</h3>
                                        <div class="text-xs text-orange-400 font-medium flex items-center gap-1 mt-1">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z"/></svg>
                                            Tutup pada {{ $category->sale_end_at ? $category->sale_end_at->format('d M Y, H:i') : 'Selesai' }} WIB
                                        </div>
                                    </div>
                                    <button @click="showModalSK = true" class="text-blue-500 text-xs font-bold hover:underline uppercase tracking-wider">S&K</button>
                                </div>

                                @if($event->is_free)
                                    @php
                                        $eventProofs = $event->getRegistrationProofs();
                                        $requiredProofs = collect($eventProofs)->filter(fn($p) => !empty($p['is_required']));
                                    @endphp
                                    @if($requiredProofs->isNotEmpty())
                                        <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                                            <p class="font-black uppercase tracking-wider text-[11px] mb-2">Sebelum mendaftar, Peserta Wajib Menyiapkan:</p>
                                            <ol class="list-decimal pl-5 space-y-1 text-xs font-semibold leading-relaxed">
                                                @foreach($requiredProofs as $proof)
                                                    <li>
                                                        {{ $proof['instruction'] }}
                                                        @if(!empty($proof['link']))
                                                            <a href="{{ $proof['link'] }}" target="_blank" rel="noopener noreferrer" class="font-black text-blue-600 hover:underline">Link</a>
                                                        @endif
                                                    </li>
                                                @endforeach
                                                <li>
                                                    <b>Screenshot E-Voucher setelah melakukan pendaftaran.</b>
                                                </li>
                                            </ol>
                                        </div>
                                    @endif
                                @endif

                                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-5">
                                    <div>
                                        <div class="text-xl font-black text-slate-900 font-outfit">
                                            @if($event->is_free)
                                                <span class="text-emerald-600">GRATIS</span>
                                            @else
                                                <div>
                                                    Rp {{ number_format($category->price, 0, ',', '.') }}<span class="text-xs text-slate-400 font-normal">/tiket</span>
                                                </div>
                                                @if(($category->service_fee ?? 0) > 0)
                                                    <div class="text-xs font-bold text-slate-500 mt-1">
                                                        + Biaya Layanan: Rp {{ number_format($category->service_fee, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="mt-2">
                                            @if($event->is_free)
                                                <span class="px-3 py-1 bg-emerald-50 text-emerald-600 text-[10px] font-bold rounded-full">Sisa Kuota: {{ $category->quota - $category->sold_count }}</span>
                                            @elseif($category->badge_text)
                                                <span class="px-3 py-1 bg-rose-50 text-rose-500 text-[10px] font-bold rounded-full">{{ $category->badge_text }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="w-full md:w-[230px] md:shrink-0">
                                        @if($event->status === 'finished')
                                            <div class="rounded-2xl border border-slate-200 bg-slate-100 p-3 md:p-4 text-center">
                                                <div class="text-[11px] font-black text-slate-500 uppercase tracking-wider mb-1">
                                                    <span x-show="lang === 'id'">Status Tiket</span>
                                                    <span x-show="lang === 'en'">Ticket Status</span>
                                                </div>
                                                <div class="text-xs font-bold text-slate-600 flex items-center justify-center gap-1.5 py-1">
                                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                    <span x-show="lang === 'id'">Acara Selesai (Ditutup)</span>
                                                    <span x-show="lang === 'en'">Event Finished (Closed)</span>
                                                </div>
                                            </div>
                                        @elseif($event->is_free)
                                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3 md:p-4">
                                                <div class="mb-2">
                                                    <div class="text-[11px] font-black text-emerald-800 uppercase tracking-wider leading-tight">
                                                        <span x-show="lang === 'id'">Jumlah Pemesanan</span>
                                                        <span x-show="lang === 'en'">Order Quantity</span>
                                                    </div>
                                                    <div class="text-[10px] font-medium text-emerald-600 mt-1 leading-tight">
                                                        <span x-show="lang === 'id'">Pilih jumlah peserta yang ingin didaftarkan</span>
                                                        <span x-show="lang === 'en'">Choose how many attendees you want to register</span>
                                                    </div>
                                                </div>
                                                @php
                                                    $maxOrderQty = $event->getMaxTicketsPerTransaction();
                                                @endphp
                                                <select 
                                                    @change="selectTicket({ id: {{ $category->id }}, name: '{{ $category->name }}', price: 0, service_fee: 0, nik_restriction: '{{ $category->nik_restriction }}', nik_restriction_message: '{{ $category->nik_restriction_message }}' }, $event.target.value)"
                                                    class="w-full bg-white border border-emerald-200 rounded-xl px-4 py-3 font-black text-slate-700 focus:ring-2 focus:ring-emerald-500 outline-none shadow-sm">
                                                    @for($i = 0; $i <= $maxOrderQty; $i++)
                                                        <option value="{{ $i }}">{{ $i }} Orang</option>
                                                    @endfor
                                                </select>
                                            </div>
                                        @else
                                            @php
                                                $maxOrderQty = $event->getMaxTicketsPerTransaction();
                                            @endphp
                                            <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-3 md:p-4">
                                                <div class="mb-2">
                                                    <div class="text-[11px] font-black text-blue-800 uppercase tracking-wider leading-tight">
                                                        <span x-show="lang === 'id'">Jumlah Pemesanan / Orang</span>
                                                        <span x-show="lang === 'en'">Order Quantity / Person</span>
                                                    </div>
                                                    <div class="text-[10px] font-medium text-blue-600 mt-1 leading-tight">
                                                        <span x-show="lang === 'id'">Pilih jumlah tiket yang ingin dibeli</span>
                                                        <span x-show="lang === 'en'">Choose how many tickets you want to purchase</span>
                                                    </div>
                                                </div>
                                                <select 
                                                    @change="selectTicket({ id: {{ $category->id }}, name: '{{ $category->name }}', price: {{ $category->price }}, service_fee: {{ (float) ($category->service_fee ?? 0) }}, nik_restriction: '{{ $category->nik_restriction }}', nik_restriction_message: '{{ $category->nik_restriction_message }}' }, $event.target.value)"
                                                    class="w-full bg-white border border-blue-200 rounded-xl px-4 py-3 font-black text-slate-700 focus:ring-2 focus:ring-blue-500 outline-none shadow-sm">
                                                    @for($i = 0; $i <= $maxOrderQty; $i++)
                                                        <option value="{{ $i }}">{{ $i }}</option>
                                                    @endfor
                                                </select>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Sidebar Summary & Form Section -->
                <div class="lg:col-span-1">
                    <div class="sticky top-8 space-y-4">
                        
                        @if($event->is_free)
                            {{-- Free Event: Step 1 (Pilih Kategori & Kontak) --}}
                            <div x-show="step === 1" class="bg-white rounded-[2.5rem] p-8 shadow-xl shadow-emerald-900/5 border border-slate-50 space-y-6">
                                <!-- Free badge -->
                                <div class="flex items-center gap-3 p-4 bg-emerald-50 rounded-2xl border border-emerald-100">
                                    <div class="w-10 h-10 bg-emerald-500 rounded-xl flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <div>
                                        <p class="text-xs font-black text-emerald-800 uppercase tracking-wider">Event Gratis</p>
                                        <p class="text-[10px] text-emerald-600 font-medium">Langsung dapat E-Voucher setelah registrasi</p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="text-sm font-medium text-slate-500" x-text="selectedCategory ? selectedCategory.name + ' (' + quantity + ' tiket)' : 'Pilih Kategori'"></div>
                                    <div class="flex justify-between items-end pt-2 border-t border-slate-100">
                                        <div class="text-slate-400 text-sm font-bold">Harga</div>
                                        <div class="text-2xl font-black text-emerald-600 font-outfit">GRATIS</div>
                                    </div>
                                </div>

                                <div class="space-y-3 pt-2 border-t border-slate-50">
                                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest">Nomor WhatsApp</label>
                                    <div class="flex rounded-2xl border-2 border-slate-100 bg-slate-50 focus-within:border-emerald-500 focus-within:bg-white transition-all overflow-hidden shadow-xs">
                                        <div class="relative bg-slate-100/80 border-r border-slate-200/70 shrink-0 flex items-center">
                                            <select x-model="mainPhoneCountryCode" @change="updateMainPhone()" 
                                                    class="h-full pl-3 pr-7 py-4 text-xs md:text-sm font-black text-slate-700 bg-transparent border-0 focus:ring-0 outline-none cursor-pointer appearance-none">
                                                <template x-for="c in countryCodes" :key="c.code">
                                                    <option :value="c.code" x-text="c.flag + ' ' + c.code"></option>
                                                </template>
                                            </select>
                                            <div class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 text-xs">▼</div>
                                        </div>
                                        <div class="relative flex-1">
                                            <input type="tel" 
                                                   inputmode="numeric" 
                                                   pattern="[0-9]*" 
                                                   autocomplete="tel" 
                                                   x-model="mainPhoneRaw" 
                                                   @input="updateMainPhone()" 
                                                   id="phone-input" 
                                                   placeholder="8xxxxxxxxxx"
                                                   class="w-full bg-transparent border-0 py-4 px-4 font-bold text-slate-700 focus:ring-0 outline-none">
                                        </div>
                                    </div>
                                </div>

                                @if($event->status === 'finished')
                                    <button type="button" 
                                            id="btn-lanjut-free"
                                            disabled
                                            class="w-full py-4 bg-slate-200 text-slate-500 rounded-2xl font-black cursor-not-allowed text-xs uppercase tracking-wider flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        <span>Acara Telah Selesai (Pendaftaran Ditutup)</span>
                                    </button>
                                @else
                                    <button @click="goToStep2" 
                                            id="btn-lanjut-free"
                                            :disabled="!selectedCategory || quantity === 0 || !phone"
                                            class="w-full py-4 bg-emerald-500 disabled:bg-slate-200 disabled:text-slate-400 text-white rounded-2xl font-black shadow-lg shadow-emerald-200 hover:bg-emerald-600 transition-all transform active:scale-95">
                                        Lanjut Isi Data Diri →
                                    </button>
                                @endif
                            </div>

                            {{-- Free Event: Step 2 (Form Data Diri) --}}
                            <div x-show="step === 2" x-cloak class="bg-white rounded-[2.5rem] p-8 shadow-xl shadow-emerald-900/5 border border-slate-50 space-y-5">
                                <div class="flex items-center gap-2 mb-2">
                                    <button @click="step = 1" class="p-2 hover:bg-slate-50 rounded-full transition">
                                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                    </button>
                                    <h3 class="font-bold text-slate-900 font-outfit">Data Peserta</h3>
                                </div>

                                <!-- Category info strip -->
                                <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100 flex items-center justify-between">
                                    <span class="text-xs font-bold text-emerald-700" x-text="selectedCategory ? selectedCategory.name + ' (' + quantity + ' Tiket)' : ''"></span>
                                    <span class="text-xs font-black text-emerald-600">GRATIS</span>
                                </div>

                                <form @submit.prevent="submitFreeRegistration" class="space-y-5">
                                    <!-- Data Pemesan (WhatsApp & Email) -->
                                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-3">
                                        <h4 class="text-xs font-black text-slate-500 uppercase tracking-widest">Informasi Kontak Pemesan</h4>

                                        <!-- Nomor WhatsApp (Readonly from Step 1) -->
                                        <div>
                                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">WhatsApp</label>
                                            <div class="relative">
                                                <div class="absolute left-3 top-1/2 -translate-y-1/2">
                                                    <svg class="w-4 h-4 text-slate-400" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                                                </div>
                                                <input type="text" x-model="phone" readonly
                                                       class="w-full bg-slate-100 border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-sm font-medium text-slate-500 outline-none">
                                            </div>
                                        </div>

                                        <!-- Email Pemesan -->
                                        <div>
                                            <label class="block text-[10px] font-black uppercase tracking-widest mb-1" :class="formTouched && !email ? 'text-rose-500' : 'text-slate-400'">Alamat Email *</label>
                                            <input type="email" x-model="email" placeholder="nama@email.com" required
                                                   :class="formTouched && !email ? 'border-rose-400 ring-2 ring-rose-100' : 'border-slate-200 focus:ring-2 focus:ring-emerald-400'"
                                                   class="w-full bg-white border rounded-xl px-4 py-2.5 text-sm font-medium outline-none transition">
                                            <p x-show="formTouched && !email" x-cloak class="mt-1 text-[10px] font-bold text-rose-500 flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                Email wajib diisi
                                            </p>
                                        </div>

                                        <div class="space-y-4" x-show="proofs.length > 0" x-cloak>
                                            <template x-for="proof in proofs" :key="proof.id">
                                                <div class="p-4 bg-slate-50 border border-slate-100 rounded-2xl">
                                                    <!-- Link/instruction -->
                                                    <template x-if="proof.link">
                                                        <a :href="proof.link" target="_blank" rel="noopener noreferrer" 
                                                           class="inline-block text-sm font-bold text-blue-600 hover:underline break-words" 
                                                           x-text="proof.instruction || 'Klik disini'"></a>
                                                    </template>
                                                    <template x-if="!proof.link">
                                                        <span class="inline-block text-sm font-bold text-slate-600 break-words" 
                                                              x-text="proof.instruction"></span>
                                                    </template>
                                                    
                                                    <label class="block text-xs font-semibold uppercase tracking-wide mt-2 mb-1" 
                                                           :class="formTouched && proof.is_required && !uploadedProofs[proof.id] ? 'text-rose-500' : 'text-slate-500'">
                                                        <span x-text="proof.label"></span> <span x-show="proof.is_required" class="text-rose-500">*</span>
                                                    </label>
                                                    
                                                    <input type="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png" :required="proof.is_required"
                                                           @change="handleProofUpload(proof.id, $event)"
                                                           :class="formTouched && proof.is_required && !uploadedProofs[proof.id] ? 'border-rose-400 ring-2 ring-rose-100' : 'border-slate-200 focus:ring-2 focus:ring-emerald-400'"
                                                           class="w-full bg-white border rounded-xl px-4 py-3 text-sm font-medium text-slate-700 file:mr-3 file:border-0 file:bg-emerald-50 file:text-emerald-700 file:font-bold file:text-xs file:rounded-lg file:px-3 file:py-1.5 outline-none transition">
                                                            
                                                     <p x-show="formTouched && proof.is_required && !uploadedProofs[proof.id]" x-cloak class="mt-2 text-xs font-bold text-rose-500 flex items-center gap-2">
                                                         <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                         <span x-text="proof.label + ' wajib diunggah'"></span>
                                                     </p>
                                                     <p x-show="!formTouched || uploadedProofs[proof.id]" class="mt-1 text-xs font-medium text-slate-400">Format: JPG/PNG, Maks. 1 MB.</p>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Attendee Selector Tabs (Only show if quantity > 1) -->
                                    <template x-if="quantity > 1">
                                        <div class="flex flex-wrap gap-1.5 p-1 bg-slate-100 rounded-xl">
                                            <template x-for="(attendee, index) in attendees" :key="index">
                                                <button type="button" 
                                                        @click="currentAttendee = index"
                                                        :class="currentAttendee === index ? 'bg-emerald-500 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                                                        class="relative flex-1 text-[10px] font-black uppercase py-2 px-1 rounded-lg text-center transition">
                                                    Peserta <span x-text="index + 1"></span>
                                                    <span x-show="formTouched && (!attendee.name || !attendee.gender)" x-cloak
                                                          class="absolute -top-1 -right-1 flex h-3 w-3">
                                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                                        <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-500"></span>
                                                    </span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- Attendee Fields Card -->
                                    <div class="bg-white border-2 border-emerald-500/10 rounded-3xl p-5 space-y-4">
                                        <div class="flex justify-between items-center pb-2 border-b border-slate-50">
                                            <span class="text-xs font-black text-emerald-800 uppercase tracking-wider">
                                                Isi Data Peserta <span x-text="currentAttendee + 1"></span> dari <span x-text="quantity"></span>
                                            </span>
                                        </div>

                                        <!-- Nama Lengkap -->
                                        <div>
                                            <label class="block text-[10px] font-black uppercase tracking-widest mb-1.5" :class="formTouched && !attendees[currentAttendee].name ? 'text-rose-500' : 'text-slate-400'">Nama Lengkap *</label>
                                            <input type="text" x-model="attendees[currentAttendee].name" placeholder="Nama lengkap sesuai KTP" required
                                                   :class="formTouched && !attendees[currentAttendee].name ? 'border-rose-400 ring-2 ring-rose-100 bg-rose-50/30' : 'border-slate-100 bg-slate-50 focus:ring-2 focus:ring-emerald-400'"
                                                   class="w-full border rounded-xl px-4 py-3 text-sm font-medium outline-none transition">
                                            <p x-show="formTouched && !attendees[currentAttendee].name" x-cloak class="mt-1 text-[10px] font-bold text-rose-500 flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                Nama lengkap wajib diisi
                                            </p>
                                        </div>

                                        <!-- Gender -->
                                        <div x-show="attendeeGenderType !== 'disabled'">
                                            <label class="block text-[10px] font-black uppercase tracking-widest mb-2" :class="formTouched && !attendees[currentAttendee].gender ? 'text-rose-500' : 'text-slate-400'">Pilihan Gender *</label>

                                            <!-- Islamic Gender Options -->
                                            <template x-if="attendeeGenderType === 'islamic'">
                                                <div class="grid grid-cols-2 gap-3">
                                                    <!-- Ikhwan -->
                                                    <label :class="attendees[currentAttendee].gender === 'ikhwan' ? 'border-amber-500 bg-amber-50 text-amber-800' : (formTouched && !attendees[currentAttendee].gender ? 'border-rose-300 bg-rose-50/30 text-slate-600' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-amber-300')"
                                                           class="flex items-center gap-3 p-3 border-2 rounded-xl cursor-pointer transition-all">
                                                        <input type="radio" x-model="attendees[currentAttendee].gender" value="ikhwan" class="sr-only">
                                                        <div :class="attendees[currentAttendee].gender === 'ikhwan' ? 'bg-amber-600' : 'bg-slate-200'" class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-all">
                                                            <div x-show="attendees[currentAttendee].gender === 'ikhwan'" class="w-2 h-2 bg-white rounded-full"></div>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-black">🧔 Ikhwan</div>
                                                            <div class="text-[9px] font-medium opacity-60">Laki-laki</div>
                                                        </div>
                                                    </label>
                                                    <!-- Akhwat -->
                                                    <label :class="attendees[currentAttendee].gender === 'akhwat' ? 'border-pink-500 bg-pink-50 text-pink-700' : (formTouched && !attendees[currentAttendee].gender ? 'border-rose-300 bg-rose-50/30 text-slate-600' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-pink-300')"
                                                           class="flex items-center gap-3 p-3 border-2 rounded-xl cursor-pointer transition-all">
                                                        <input type="radio" x-model="attendees[currentAttendee].gender" value="akhwat" class="sr-only">
                                                        <div :class="attendees[currentAttendee].gender === 'akhwat' ? 'bg-pink-500' : 'bg-slate-200'" class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-all">
                                                            <div x-show="attendees[currentAttendee].gender === 'akhwat'" class="w-2 h-2 bg-white rounded-full"></div>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-black">🧕 Akhwat</div>
                                                            <div class="text-[9px] font-medium opacity-60">Perempuan</div>
                                                        </div>
                                                    </label>
                                                </div>
                                            </template>

                                            <!-- General Gender Options -->
                                            <template x-if="attendeeGenderType === 'general'">
                                                <div class="grid grid-cols-2 gap-3">
                                                    <!-- Laki-laki -->
                                                    <label :class="attendees[currentAttendee].gender === 'laki-laki' ? 'border-blue-500 bg-blue-50 text-blue-700' : (formTouched && !attendees[currentAttendee].gender ? 'border-rose-300 bg-rose-50/30 text-slate-600' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-blue-300')"
                                                           class="flex items-center gap-3 p-3 border-2 rounded-xl cursor-pointer transition-all">
                                                        <input type="radio" x-model="attendees[currentAttendee].gender" value="laki-laki" class="sr-only">
                                                        <div :class="attendees[currentAttendee].gender === 'laki-laki' ? 'bg-blue-500' : 'bg-slate-200'" class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-all">
                                                            <div x-show="attendees[currentAttendee].gender === 'laki-laki'" class="w-2 h-2 bg-white rounded-full"></div>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-black">👨 Laki-laki</div>
                                                            <div class="text-[9px] font-medium opacity-60">Pria</div>
                                                        </div>
                                                    </label>
                                                    <!-- Perempuan -->
                                                    <label :class="attendees[currentAttendee].gender === 'perempuan' ? 'border-pink-500 bg-pink-50 text-pink-700' : (formTouched && !attendees[currentAttendee].gender ? 'border-rose-300 bg-rose-50/30 text-slate-600' : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-pink-300')"
                                                           class="flex items-center gap-3 p-3 border-2 rounded-xl cursor-pointer transition-all">
                                                        <input type="radio" x-model="attendees[currentAttendee].gender" value="perempuan" class="sr-only">
                                                        <div :class="attendees[currentAttendee].gender === 'perempuan' ? 'bg-pink-500' : 'bg-slate-200'" class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-all">
                                                            <div x-show="attendees[currentAttendee].gender === 'perempuan'" class="w-2 h-2 bg-white rounded-full"></div>
                                                        </div>
                                                        <div>
                                                            <div class="text-sm font-black">👩 Perempuan</div>
                                                            <div class="text-[9px] font-medium opacity-60">Wanita</div>
                                                        </div>
                                                    </label>
                                                </div>
                                            </template>

                                            <p x-show="formTouched && !attendees[currentAttendee].gender" x-cloak class="mt-2 text-[10px] font-bold text-rose-500 flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                Pilih gender wajib
                                            </p>
                                        </div>

                                        <!-- Pertanyaan Kustom Transaksi / Tambahan Peserta -->
                                        <template x-if="customFields.length > 0">
                                            <div class="space-y-3 pt-2">
                                                <template x-for="(field, fIdx) in customFields" :key="field.id">
                                                    <div class="p-4 bg-amber-50/70 border border-amber-200/80 rounded-2xl space-y-2">
                                                        <label class="block text-xs font-black text-amber-900 tracking-wide text-left">
                                                            <span x-text="field.label"></span>
                                                            <span x-show="field.is_required" class="text-rose-500 font-bold">*</span>
                                                        </label>

                                                        <p x-show="field.helper_text" class="text-[11px] text-amber-800/80 italic -mt-1 text-left" x-text="field.helper_text"></p>

                                                        <!-- Select Dropdown -->
                                                        <template x-if="field.type === 'select'">
                                                            <select x-model="attendees[currentAttendee].custom_answers[field.id]"
                                                                    :required="field.is_required"
                                                                    @change="if(fIdx === 0) attendees[currentAttendee].umroh_answer = $event.target.value"
                                                                    class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800">
                                                                <option value="" disabled selected>Pilih salah satu...</option>
                                                                <template x-for="opt in (field.options || [])" :key="opt">
                                                                    <option :value="opt" x-text="opt"></option>
                                                                </template>
                                                            </select>
                                                        </template>

                                                        <!-- Textarea -->
                                                        <template x-if="field.type === 'textarea'">
                                                            <textarea x-model="attendees[currentAttendee].custom_answers[field.id]"
                                                                      :required="field.is_required"
                                                                      @input="if(fIdx === 0) attendees[currentAttendee].umroh_answer = $event.target.value"
                                                                      :placeholder="field.placeholder || 'Jawaban Anda...'"
                                                                      rows="3"
                                                                      class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800"></textarea>
                                                        </template>

                                                        <!-- Number -->
                                                        <template x-if="field.type === 'number'">
                                                            <input type="number" x-model="attendees[currentAttendee].custom_answers[field.id]"
                                                                   :required="field.is_required"
                                                                   @input="if(fIdx === 0) attendees[currentAttendee].umroh_answer = $event.target.value"
                                                                   :placeholder="field.placeholder || '0'"
                                                                   class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800">
                                                        </template>

                                                        <!-- Tanggal Lahir / Date (Mode Kalender) -->
                                                        <template x-if="field.type === 'date' || isDateField(field)">
                                                            <div class="relative">
                                                                <input type="date" 
                                                                       x-model="attendees[currentAttendee].custom_answers[field.id]"
                                                                       :required="field.is_required"
                                                                       :max="isBirthDateField(field) ? todayDate : null"
                                                                       @change="if(fIdx === 0) attendees[currentAttendee].umroh_answer = $event.target.value"
                                                                       class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800 cursor-pointer">
                                                            </div>
                                                        </template>

                                                        <!-- Nomor HP / Phone (Dengan Kode Negara) -->
                                                        <template x-if="(field.type === 'phone' || isPhoneField(field)) && !isDateField(field)">
                                                            <div x-data="{
                                                                cc: '+62',
                                                                num: '',
                                                                init() {
                                                                    const parsed = parsePhone(attendees[currentAttendee]?.custom_answers?.[field.id]);
                                                                    this.cc = parsed.cc;
                                                                    this.num = parsed.num;
                                                                },
                                                                update() {
                                                                    let clean = (this.num || '').toString().replace(/\D/g, '');
                                                                    const ccDigits = this.cc.replace(/\D/g, '');
                                                                    if (clean.startsWith(ccDigits)) {
                                                                        clean = clean.substring(ccDigits.length);
                                                                    } else if (clean.startsWith('0')) {
                                                                        clean = clean.substring(1);
                                                                    }
                                                                    this.num = clean;
                                                                    const full = clean ? (this.cc + clean) : '';
                                                                    if (!attendees[currentAttendee].custom_answers) {
                                                                        attendees[currentAttendee].custom_answers = {};
                                                                    }
                                                                    attendees[currentAttendee].custom_answers[field.id] = full;
                                                                    if (fIdx === 0) attendees[currentAttendee].umroh_answer = full;
                                                                }
                                                            }" x-init="init()" class="flex rounded-xl border border-amber-200 bg-white overflow-hidden shadow-xs focus-within:ring-2 focus-within:ring-amber-400">
                                                                <div class="relative bg-amber-50/70 border-r border-amber-200 shrink-0 flex items-center">
                                                                    <select x-model="cc" @change="update()" class="h-full pl-3 pr-7 py-3 text-xs md:text-sm font-black text-amber-900 bg-transparent border-0 focus:ring-0 outline-none cursor-pointer appearance-none">
                                                                        <template x-for="c in countryCodes" :key="c.code">
                                                                            <option :value="c.code" x-text="c.flag + ' ' + c.code"></option>
                                                                        </template>
                                                                    </select>
                                                                    <div class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-amber-600 text-xs">▼</div>
                                                                </div>
                                                                <input type="tel" 
                                                                       inputmode="numeric" 
                                                                       pattern="[0-9]*" 
                                                                       x-model="num" 
                                                                       @input="update()" 
                                                                       :placeholder="field.placeholder || '812-3456-7890'"
                                                                       :required="field.is_required"
                                                                       class="flex-1 px-4 py-3 text-sm font-medium border-0 focus:ring-0 outline-none text-slate-800 bg-transparent">
                                                            </div>
                                                        </template>

                                                        <!-- Text (Default) -->
                                                        <template x-if="(field.type === 'text' || !field.type) && !isDateField(field) && !isPhoneField(field)">
                                                            <input type="text" x-model="attendees[currentAttendee].custom_answers[field.id]"
                                                                   :required="field.is_required"
                                                                   @input="if(fIdx === 0) attendees[currentAttendee].umroh_answer = $event.target.value"
                                                                   :placeholder="field.placeholder || 'Jawaban Anda...'"
                                                                   class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800">
                                                        </template>

                                                        <p x-show="formTouched && field.is_required && (!attendees[currentAttendee].custom_answers || !attendees[currentAttendee].custom_answers[field.id] || !attendees[currentAttendee].custom_answers[field.id].toString().trim())" 
                                                           x-cloak class="mt-1 text-[10px] font-bold text-rose-500 flex items-center gap-1">
                                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                            <span x-text="field.label + ' wajib diisi'"></span>
                                                        </p>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>

                                        <!-- Legacy Umroh Question (Fallback if customFields is empty but umrohQuestionEnabled is true) -->
                                        <template x-if="customFields.length === 0 && umrohQuestionEnabled">
                                            <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl space-y-2">
                                                @php
                                                    $qText = $event->meta['custom_question_text'] ?? 'Alumni Grup Keberangkatan Tanggal Berapa?';
                                                    $qType = $event->meta['custom_question_type'] ?? 'text';
                                                    $qOptions = $event->meta['custom_question_options'] ?? [];
                                                @endphp
                                                <label class="block text-[10px] font-black text-amber-700 uppercase tracking-widest text-left">
                                                    🕌 {{ $qText }}
                                                </label>
                                                @if($qType === 'select')
                                                    <select x-model="attendees[currentAttendee].umroh_answer"
                                                            class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800">
                                                        <option value="" disabled selected>Pilih salah satu...</option>
                                                        @foreach($qOptions as $opt)
                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <p class="text-[10px] text-amber-600 text-left">Jika lebih dari 1X, Maka bisa diisi keberangkatan paling terakhir</p>
                                                    <input type="text" x-model="attendees[currentAttendee].umroh_answer"
                                                           placeholder="Contoh: 13 Januari 2024"
                                                           class="w-full bg-white border border-amber-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-amber-400 outline-none transition text-slate-800">
                                                @endif
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Navigation buttons within form -->
                                    <template x-if="quantity > 1">
                                        <div class="flex justify-between gap-3">
                                            <button type="button" 
                                                    @click="if(currentAttendee > 0) currentAttendee--" 
                                                    :disabled="currentAttendee === 0"
                                                    class="flex-1 py-2 px-3 bg-slate-100 disabled:opacity-40 text-slate-700 font-bold rounded-xl text-xs transition">
                                                ← Sebelumnya
                                            </button>
                                            <button type="button" 
                                                    @click="if(currentAttendee < quantity - 1) currentAttendee++" 
                                                    :disabled="currentAttendee === quantity - 1"
                                                    class="flex-1 py-2 px-3 bg-slate-900 disabled:opacity-40 text-white font-bold rounded-xl text-xs transition">
                                                Berikutnya →
                                            </button>
                                        </div>
                                    </template>

                                    <!-- Summary & Submit -->
                                    <div class="pt-2 border-t border-slate-100">
                                        <div class="flex justify-between items-center p-4 bg-emerald-50 rounded-2xl border border-emerald-100 mb-4">
                                            <span class="text-xs font-bold text-emerald-700">Total Biaya Registrasi</span>
                                            <span class="text-xl font-black text-emerald-600 font-outfit">GRATIS</span>
                                        </div>

                                        <!-- Validation Error Summary -->
                                        <div x-show="formTouched && (!email || proofs.some(p => p.is_required && !uploadedProofs[p.id]) || attendees.some(a => !a.name || (attendeeGenderType !== 'disabled' && !a.gender) || customFields.some(f => f.is_required && (!a.custom_answers || !a.custom_answers[f.id] || !a.custom_answers[f.id].toString().trim()))))" 
                                             x-cloak
                                             class="p-3 bg-rose-50 border border-rose-200 rounded-2xl mb-4 space-y-1">
                                            <div class="flex items-center gap-2 mb-1">
                                                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                                <span class="text-[10px] font-black text-rose-700 uppercase tracking-wider">Lengkapi data berikut:</span>
                                            </div>
                                            <ul class="text-[10px] font-bold text-rose-600 space-y-0.5 pl-6 list-disc">
                                                <li x-show="!email">Alamat Email</li>
                                                <template x-for="proof in proofs.filter(p => p.is_required && !uploadedProofs[p.id])" :key="proof.id">
                                                    <li x-text="proof.label"></li>
                                                </template>
                                                <template x-for="(attendee, idx) in attendees" :key="idx">
                                                    <template x-if="!attendee.name || (attendeeGenderType !== 'disabled' && !attendee.gender) || customFields.some(f => f.is_required && (!attendee.custom_answers || !attendee.custom_answers[f.id] || !attendee.custom_answers[f.id].toString().trim()))">
                                                        <li>
                                                            <span x-text="'Peserta ' + (idx + 1) + ': '"></span>
                                                            <span x-show="!attendee.name">Nama</span>
                                                            <span x-show="!attendee.name && attendeeGenderType !== 'disabled' && !attendee.gender">, </span>
                                                            <span x-show="attendeeGenderType !== 'disabled' && !attendee.gender">Gender</span>
                                                            <template x-for="f in customFields.filter(f => f.is_required && (!attendee.custom_answers || !attendee.custom_answers[f.id] || !attendee.custom_answers[f.id].toString().trim()))" :key="f.id">
                                                                <span x-text="', ' + f.label"></span>
                                                            </template>
                                                        </li>
                                                    </template>
                                                </template>
                                            </ul>
                                        </div>

                                        <button type="submit" 
                                                id="btn-daftar-submit"
                                                :disabled="isSubmitting"
                                                class="w-full py-4 rounded-2xl font-black shadow-lg transition transform active:scale-95 disabled:bg-slate-300 disabled:text-slate-400 flex items-center justify-center gap-3">
                                            <template x-if="isSubmitting">
                                                <svg class="animate-spin h-5 w-5 text-black" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                            </template>
                                            <span x-text="isSubmitting ? 'Memproses...' : '✅ Daftar & Dapatkan E-Voucher'"></span>
                                        </button>
                                    </div>
                                </form>
                            </div>

                        @else
                            {{-- ============================================
                                 PAID EVENT: Existing Flow (unchanged)
                                 ============================================ --}}

                            <!-- Step 1: Summary & NIK -->
                            <div x-show="step === 1" class="bg-white rounded-[2.5rem] p-8 shadow-xl shadow-blue-900/5 border border-slate-50 space-y-6 animate-in fade-in slide-in-from-right-4 duration-300">
                                <div class="space-y-4">
                                    <div class="text-sm font-medium text-slate-500" x-text="selectedCategory ? selectedCategory.name : 'Pilih Tiket'"></div>
                                    <div class="space-y-1.5 pt-2 border-t border-slate-100" x-show="selectedCategory">
                                        <div class="flex justify-between items-center text-xs">
                                            <span class="text-slate-500">Harga Tiket (<span x-text="quantity"></span>x)</span>
                                            <span class="font-bold text-slate-800">Rp <span x-text="subtotalTickets.toLocaleString('id-ID')"></span></span>
                                        </div>
                                        <template x-if="subtotalServiceFee > 0">
                                            <div class="flex justify-between items-center text-xs">
                                                <span class="text-slate-500">Biaya Layanan (<span x-text="quantity"></span>x)</span>
                                                <span class="font-bold text-slate-800">Rp <span x-text="subtotalServiceFee.toLocaleString('id-ID')"></span></span>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Promo Code Section -->
                                    <div class="pt-4 border-t border-slate-50 space-y-3" x-show="quantity > 0">
                                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest">Punya Kode Promo?</label>
                                        <div class="flex items-stretch gap-2">
                                            <input type="text" x-model="promoCode" placeholder="Masukkan kode" 
                                                   class="flex-1 min-w-0 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm font-bold focus:border-blue-500 focus:bg-white outline-none uppercase transition-all">
                                            <button type="button" @click="applyPromo" class="shrink-0 whitespace-nowrap px-4 py-2.5 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition active:scale-95 shadow-sm">
                                                Gunakan
                                            </button>
                                        </div>
                                        <p x-show="promoMessage" :class="promoStatus === 'success' ? 'text-emerald-600' : 'text-rose-600'" class="text-[10px] font-bold" x-text="promoMessage"></p>

                                        <div class="flex justify-between items-center text-emerald-600 font-bold text-sm" x-show="discount > 0">
                                            <span>Potongan Promo</span>
                                            <span>- Rp <span x-text="discount.toLocaleString('id-ID')"></span></span>
                                        </div>
                                    </div>

                                    <div class="flex justify-between items-end pt-4 border-t border-slate-100">
                                        <div class="text-slate-400 text-sm font-bold">Total (<span x-text="quantity">0</span> tiket)</div>
                                        <div class="text-2xl font-black text-slate-900 font-outfit">
                                            Rp <span x-text="total.toLocaleString('id-ID')">0</span>
                                        </div>
                                    </div>
                                </div>

                                <template x-if="customFields.length === 0">
                                    <div class="space-y-3 pt-4 border-t border-slate-50">
                                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest">Data Pemesan (NIK)</label>
                                        <div class="relative">
                                            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-4 0a2 2 0 012-2h2a2 2 0 012 2v1m-6 0h6"/></svg>
                                            </div>
                                            <input type="text" x-model="nik" placeholder="Masukkan 16 Digit NIK" maxlength="16"
                                                   class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl py-4 pl-12 pr-4 font-bold text-slate-700 focus:border-blue-500 focus:bg-white transition-all outline-none">
                                        </div>
                                    </div>
                                </template>

                                @if($event->status === 'finished')
                                    <button type="button" 
                                            disabled
                                            class="w-full py-4 bg-slate-200 text-slate-500 rounded-2xl font-black cursor-not-allowed text-xs uppercase tracking-wider flex items-center justify-center gap-2">
                                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        <span>Acara Telah Selesai (Penjualan Ditutup)</span>
                                    </button>
                                @else
                                    <button @click="goToStep2" 
                                            :disabled="!selectedCategory || quantity === 0"
                                            class="w-full py-4 bg-blue-500 disabled:bg-blue-200 text-white rounded-2xl font-black shadow-lg shadow-blue-200 hover:bg-blue-600 transition-all transform active:scale-95">
                                        <span x-show="customFields.length > 0">Lanjut Isi Data Peserta →</span>
                                        <span x-show="customFields.length === 0">Lanjut Pembayaran</span>
                                    </button>
                                @endif
                            </div>

                            <!-- Step 2: Customer Details & Payment -->
                            <div x-show="step === 2" x-cloak class="bg-white rounded-[2.5rem] p-8 shadow-xl shadow-blue-900/5 border border-slate-50 space-y-6 animate-in fade-in slide-in-from-right-4 duration-300">
                                <div class="flex items-center gap-2 mb-4">
                                    <button @click="step = 1" class="p-2 hover:bg-slate-50 rounded-full transition">
                                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                    </button>
                                    <h3 class="font-bold text-slate-900 font-outfit" x-text="customFields.length > 0 ? 'Data Peserta' : 'Detail Pembayaran'"></h3>
                                </div>

                                <form @submit.prevent="submitBooking" class="space-y-4">
                                    <template x-if="customFields.length === 0">
                                        <div class="space-y-3">
                                            <input type="text" x-model="name" placeholder="Nama Lengkap" :required="customFields.length === 0"
                                                    class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                            <div class="flex rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs focus-within:ring-2 focus-within:ring-blue-500">
                                                <div class="relative bg-slate-50 border-r border-slate-200 shrink-0 flex items-center">
                                                    <select x-model="mainPhoneCountryCode" @change="updateMainPhone()" 
                                                            class="h-full pl-3 pr-7 py-2.5 text-xs font-bold text-slate-700 bg-transparent border-0 focus:ring-0 outline-none cursor-pointer appearance-none">
                                                        <template x-for="c in countryCodes" :key="c.code">
                                                            <option :value="c.code" x-text="c.flag + ' ' + c.code"></option>
                                                        </template>
                                                    </select>
                                                    <div class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 text-xs">▼</div>
                                                </div>
                                                <input type="tel" inputmode="numeric" pattern="[0-9]*" x-model="mainPhoneRaw" @input="updateMainPhone()" placeholder="Nomor HP / WhatsApp (8xxxxxxxxxx)" :required="customFields.length === 0"
                                                       class="flex-1 px-4 py-2.5 text-sm focus:ring-0 outline-none border-0 text-slate-800 bg-transparent">
                                            </div>
                                            <input type="email" x-model="email" placeholder="Alamat Email" :required="customFields.length === 0"
                                                    class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                        </div>
                                    </template>

                                    <!-- Pertanyaan Kustom Transaksi (Paid Event) -->
                                    <template x-if="customFields.length > 0">
                                        <div class="space-y-3 pt-2">
                                            <template x-for="(field, fIdx) in customFields" :key="field.id">
                                                <div class="p-4 bg-slate-50 border border-slate-100 rounded-2xl space-y-2">
                                                    <label class="block text-xs font-bold text-slate-700 text-left">
                                                        <span x-text="field.label"></span>
                                                        <span x-show="field.is_required" class="text-rose-500 font-bold">*</span>
                                                    </label>

                                                    <p x-show="field.helper_text" class="text-[11px] text-slate-500 italic -mt-1 text-left" x-text="field.helper_text"></p>

                                                    <template x-if="field.type === 'select'">
                                                        <select x-model="customAnswers[field.id]"
                                                                :required="field.is_required"
                                                                class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition text-slate-800">
                                                            <option value="" disabled selected>Pilih salah satu...</option>
                                                            <template x-for="opt in (field.options || [])" :key="opt">
                                                                <option :value="opt" x-text="opt"></option>
                                                            </template>
                                                        </select>
                                                    </template>

                                                    <template x-if="field.type === 'textarea'">
                                                        <textarea x-model="customAnswers[field.id]"
                                                                  :required="field.is_required"
                                                                  :placeholder="field.placeholder || 'Jawaban Anda...'"
                                                                  rows="3"
                                                                  class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition text-slate-800"></textarea>
                                                    </template>

                                                    <template x-if="field.type === 'number'">
                                                        <input type="number" x-model="customAnswers[field.id]"
                                                               :required="field.is_required"
                                                               :placeholder="field.placeholder || '0'"
                                                               class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition text-slate-800">
                                                    </template>

                                                    <!-- Tanggal Lahir / Date (Mode Kalender) -->
                                                    <template x-if="field.type === 'date' || isDateField(field)">
                                                        <div class="relative">
                                                            <input type="date" 
                                                                   x-model="customAnswers[field.id]"
                                                                   :required="field.is_required"
                                                                   :max="isBirthDateField(field) ? todayDate : null"
                                                                   class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition text-slate-800 cursor-pointer">
                                                        </div>
                                                    </template>

                                                    <!-- Nomor HP / Phone (Dengan Kode Negara) -->
                                                    <template x-if="(field.type === 'phone' || isPhoneField(field)) && !isDateField(field)">
                                                        <div x-data="{
                                                            cc: '+62',
                                                            num: '',
                                                            init() {
                                                                const parsed = parsePhone(customAnswers?.[field.id]);
                                                                this.cc = parsed.cc;
                                                                this.num = parsed.num;
                                                            },
                                                            update() {
                                                                let clean = (this.num || '').toString().replace(/\D/g, '');
                                                                const ccDigits = this.cc.replace(/\D/g, '');
                                                                if (clean.startsWith(ccDigits)) {
                                                                    clean = clean.substring(ccDigits.length);
                                                                } else if (clean.startsWith('0')) {
                                                                    clean = clean.substring(1);
                                                                }
                                                                this.num = clean;
                                                                const full = clean ? (this.cc + clean) : '';
                                                                customAnswers[field.id] = full;
                                                            }
                                                        }" x-init="init()" class="flex rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs focus-within:ring-2 focus-within:ring-blue-500">
                                                            <div class="relative bg-slate-50 border-r border-slate-200 shrink-0 flex items-center">
                                                                <select x-model="cc" @change="update()" class="h-full pl-3 pr-7 py-3 text-xs md:text-sm font-bold text-slate-700 bg-transparent border-0 focus:ring-0 outline-none cursor-pointer appearance-none">
                                                                    <template x-for="c in countryCodes" :key="c.code">
                                                                        <option :value="c.code" x-text="c.flag + ' ' + c.code"></option>
                                                                    </template>
                                                                </select>
                                                                <div class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 text-xs">▼</div>
                                                            </div>
                                                            <input type="tel" 
                                                                   inputmode="numeric" 
                                                                   pattern="[0-9]*" 
                                                                   x-model="num" 
                                                                   @input="update()" 
                                                                   :placeholder="field.placeholder || '812-3456-7890'"
                                                                   :required="field.is_required"
                                                                   class="flex-1 px-4 py-3 text-sm font-medium border-0 focus:ring-0 outline-none text-slate-800 bg-transparent">
                                                        </div>
                                                    </template>

                                                    <!-- Text (Default) -->
                                                    <template x-if="(field.type === 'text' || !field.type) && !isDateField(field) && !isPhoneField(field)">
                                                        <input type="text" x-model="customAnswers[field.id]"
                                                               :required="field.is_required"
                                                               :placeholder="field.placeholder || 'Jawaban Anda...'"
                                                               class="w-full bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition text-slate-800">
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="customFields.length === 0">
                                        @if($isWaNotifEnabled || $isEmailNotifEnabled)
                                            <div class="space-y-2 pt-2">
                                                @if($isWaNotifEnabled)
                                                    <label class="flex items-center gap-3 cursor-pointer">
                                                        <input type="checkbox" x-model="notifWA" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                                        <span class="text-xs text-slate-600 font-medium">Kirim notifikasi ke WhatsApp</span>
                                                    </label>
                                                @endif
                                                @if($isEmailNotifEnabled)
                                                    <label class="flex items-center gap-3 cursor-pointer">
                                                        <input type="checkbox" x-model="notifEmail" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                                        <span class="text-xs text-slate-600 font-medium">Kirim notifikasi ke Email</span>
                                                    </label>
                                                @endif
                                            </div>
                                        @endif
                                    </template>

                                    <div class="pt-4 space-y-4">
                                        <div class="flex justify-between items-center p-4 bg-slate-50 rounded-2xl">
                                            <span class="text-xs font-bold text-slate-500">Total Pembayaran</span>
                                            <span class="text-xl font-black text-blue-600 font-outfit">Rp <span x-text="total.toLocaleString('id-ID')"></span></span>
                                        </div>

                                        <!-- Persetujuan Syarat & Ketentuan (Wajib) -->
                                        <div class="p-4 bg-slate-50/80 border border-slate-200/80 rounded-2xl space-y-3">
                                            <label class="flex items-start gap-3 cursor-pointer group">
                                                <input type="checkbox" x-model="agreedTerms1" required 
                                                       class="mt-0.5 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 shrink-0 cursor-pointer">
                                                <span class="text-[11px] font-bold text-slate-700 leading-relaxed uppercase group-hover:text-slate-900 transition text-left">
                                                    SAYA TELAH MEMBACA DAN MEMAHAMI PERSYARATAN DAN KETENTUAN PEMBELIAN DAN PENGGUNAAN E-TICKET YANG TERTERA DI ATAS.
                                                </span>
                                            </label>

                                            <label class="flex items-start gap-3 cursor-pointer group">
                                                <input type="checkbox" x-model="agreedTerms2" required 
                                                       class="mt-0.5 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 shrink-0 cursor-pointer">
                                                <span class="text-[11px] font-bold text-slate-700 leading-relaxed uppercase group-hover:text-slate-900 transition text-left">
                                                    SAYA MENYETUJUI DAN MEMBERIKAN IZIN UNTUK TERKAIT SECARA SAH DENGAN PERSYARATAN DAN KETENTUAN TERSEBUT.
                                                </span>
                                            </label>

                                            <div class="pt-1 text-right">
                                                <button type="button" @click="showModalSK = true" 
                                                        class="text-[11px] font-bold text-blue-600 hover:text-blue-800 hover:underline inline-flex items-center gap-1">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    Lihat Syarat & Ketentuan Lengkap
                                                </button>
                                            </div>
                                        </div>

                                        <button type="submit" 
                                                :disabled="isSubmitting || !agreedTerms1 || !agreedTerms2"
                                                :class="(!agreedTerms1 || !agreedTerms2) ? 'bg-slate-300 cursor-not-allowed shadow-none' : 'bg-blue-600 hover:bg-blue-700 shadow-lg shadow-blue-200 active:scale-95'"
                                                class="w-full py-4 text-white rounded-2xl font-black transition transform flex items-center justify-center gap-3">
                                            <template x-if="isSubmitting">
                                                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                            </template>
                                            <span x-text="isSubmitting ? 'Memproses...' : 'Bayar Sekarang'"></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>
 
    <!-- Modal S&K -->
    <div x-show="showModalSK" 
         x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in duration-300">
        <div @click.away="showModalSK = false" 
             class="bg-white w-full max-w-2xl rounded-[2.5rem] shadow-2xl overflow-hidden animate-in zoom-in-95 duration-300">
            <div class="p-8 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h3 class="text-xl font-black text-slate-900 font-outfit">Syarat & Ketentuan</h3>
                <button @click="showModalSK = false" class="p-2 hover:bg-white rounded-full transition shadow-sm">
                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-8 max-h-[60vh] overflow-y-auto text-slate-600 terms-content">
                @php
                    $modalTerms = $event->terms_conditions ?: ($event->tenant->terms_conditions ?? null);
                    $formatTermsInline = function ($text) {
                        $escaped = e($text);
                        $escaped = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $escaped);
                        $escaped = preg_replace('/__(.*?)__/', '<strong>$1</strong>', $escaped);
                        $escaped = preg_replace('/\*(.*?)\*/', '<em>$1</em>', $escaped);

                        return $escaped;
                    };
                    $renderPlainTerms = function ($text) use ($formatTermsInline) {
                        $lines = preg_split('/\R/u', trim((string) $text));
                        $html = '';
                        $openList = null;

                        $closeList = function () use (&$html, &$openList) {
                            if ($openList) {
                                $html .= "</{$openList}>";
                                $openList = null;
                            }
                        };

                        foreach ($lines as $line) {
                            $line = trim($line);

                            if ($line === '') {
                                $closeList();
                                continue;
                            }

                            if (preg_match('/^[-*•]\s+(.+)$/u', $line, $matches)) {
                                if ($openList !== 'ul') {
                                    $closeList();
                                    $html .= '<ul>';
                                    $openList = 'ul';
                                }

                                $html .= '<li>' . $formatTermsInline($matches[1]) . '</li>';
                                continue;
                            }

                            if (preg_match('/^\d+[\.)]\s+(.+)$/u', $line, $matches)) {
                                if ($openList !== 'ol') {
                                    $closeList();
                                    $html .= '<ol>';
                                    $openList = 'ol';
                                }

                                $html .= '<li>' . $formatTermsInline($matches[1]) . '</li>';
                                continue;
                            }

                            $closeList();
                            $html .= '<p>' . $formatTermsInline($line) . '</p>';
                        }

                        $closeList();

                        return $html;
                    };
                    $modalTermsHtml = $modalTerms && $modalTerms !== strip_tags($modalTerms)
                        ? $modalTerms
                        : $renderPlainTerms($modalTerms);
                @endphp
                @if($modalTerms)
                    <div>
                        {!! $modalTermsHtml !!}
                    </div>
                @else
                    <div class="text-center py-10 space-y-4">
                        <div class="w-16 h-16 bg-orange-50 rounded-full flex items-center justify-center mx-auto text-orange-500">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <p class="font-medium">Belum ada Syarat & Ketentuan khusus untuk event ini.</p>
                    </div>
                @endif
            </div>
            <div class="p-8 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button @click="showModalSK = false" class="px-8 py-3 bg-orange-600 text-white rounded-xl font-bold hover:bg-orange-700 transition shadow-lg shadow-orange-200">
                    Saya Mengerti
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Invitation Code (Free Event Mode) -->
    <div x-show="isFreeEvent && !invitationUnlocked"
         x-cloak
         class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-md">
        <div class="bg-white w-full max-w-md rounded-[2rem] shadow-2xl overflow-hidden border border-slate-100">
            <div class="p-8 text-center">
                <div class="w-16 h-16 bg-orange-50 text-orange-500 rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-sm">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h3 class="text-2xl font-black text-slate-900 font-outfit mb-2">Invitation Code</h3>
                <p class="text-sm text-slate-500 mb-6 leading-relaxed">
                    Masukkan invitation code untuk membuka halaman event <span class="font-semibold text-slate-700">{{ $event->name }}</span>.
                </p>

                <form @submit.prevent="verifyInvitationCode()" class="space-y-4 text-left">
                    <div>
                        <label for="invitation_code_input" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                            Kode Undangan
                        </label>
                        <input id="invitation_code_input"
                               type="text"
                               x-model="invitationCodeInput"
                               @input="invitationError = ''"
                               placeholder="Masukkan invitation code..."
                               autocomplete="off"
                               autofocus
                               class="w-full px-4 py-3.5 rounded-xl border border-slate-200 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 outline-none text-slate-800 font-semibold transition">
                        <p x-show="invitationError" x-text="invitationError" class="mt-2 text-xs font-semibold text-rose-600"></p>
                    </div>

                    <button type="submit"
                            :disabled="isVerifyingInvitation"
                            class="w-full py-3.5 px-6 rounded-xl font-extrabold text-sm shadow-lg transition disabled:opacity-60 disabled:cursor-not-allowed">
                        <span x-show="!isVerifyingInvitation">Buka Event</span>
                        <span x-show="isVerifyingInvitation">Memeriksa...</span>
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-slate-100">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-400 hover:text-slate-600 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
