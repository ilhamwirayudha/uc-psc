@if(session('error') || $errors->any())
    @php
        $serverErrorBag = $errors->toArray();
        $hasServerSessionError = (bool) session('error');
    @endphp
    <div id="ucpsc-server-errors"
         class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 sm:p-5 shadow-xs flex items-start gap-3.5"
         role="alert"
         x-init="(() => {
             const serverErrors = @js($serverErrorBag);
             const hasSessionError = @js($hasServerSessionError);

             const findFieldTarget = (rawKey) => {
                 const baseKey = String(rawKey || '').split('.')[0];
                 const inputEl = document.querySelector(`[name='${baseKey}']`)
                     || document.querySelector(`[name='${baseKey}[]']`)
                     || document.querySelector(`[name^='${baseKey}[']`);
                 const cardEl = document.getElementById('card_' + baseKey)
                     || (inputEl ? (inputEl.closest('[id^=\'card_\']') || inputEl.closest('.bg-white') || inputEl) : null);
                 let targetPage = null;
                 let node = cardEl || inputEl;
                 while (node && node !== document.body) {
                     const expr = node.getAttribute ? (node.getAttribute('x-show') || '') : '';
                     const m = expr.match(/page\s*===\s*(\d+)/);
                     if (m) {
                         targetPage = parseInt(m[1], 10);
                         break;
                     }
                     node = node.parentElement;
                 }
                 return { baseKey, inputEl, cardEl, targetPage };
             };

             const applyRedHighlight = (rawKey, firstMsg) => {
                 const { baseKey, inputEl, cardEl } = findFieldTarget(rawKey);
                 if (typeof errors === 'object' && errors !== null && firstMsg) {
                     errors[baseKey] = firstMsg;
                 }

                 const inputs = document.querySelectorAll(`[name='${baseKey}'], [name='${baseKey}[]'], [name^='${baseKey}[']`);
                 if (cardEl && cardEl !== inputEl) {
                     cardEl.style.borderColor = '#fb7185';
                     cardEl.style.backgroundColor = 'rgba(255, 241, 242, 0.45)';
                 }

                 inputs.forEach((el) => {
                     const isChoice = el.type === 'radio' || el.type === 'checkbox';
                     if (!isChoice) {
                         el.style.borderColor = '#e11d48';
                         el.style.backgroundColor = '#fff1f2';
                         el.style.boxShadow = '0 0 0 4px rgba(225, 29, 72, 0.16)';
                     }
                     const clearHighlight = () => {
                         inputs.forEach((inp) => {
                             inp.style.borderColor = '';
                             inp.style.backgroundColor = '';
                             inp.style.boxShadow = '';
                         });
                         if (cardEl && cardEl !== inputEl) {
                             cardEl.style.borderColor = '';
                             cardEl.style.backgroundColor = '';
                         }
                         if (typeof errors === 'object' && errors !== null) {
                             delete errors[baseKey];
                         }
                         const fallback = (cardEl || el.parentElement)?.querySelector(`.ucpsc-server-inline-err[data-err-for='${baseKey}']`);
                         if (fallback) fallback.remove();
                     };
                     el.addEventListener('input', clearHighlight, { once: true });
                     el.addEventListener('change', clearHighlight, { once: true });
                 });

                 if (inputEl && firstMsg) {
                     $nextTick(() => {
                         const container = cardEl || inputEl.parentElement;
                         if (!container) return;
                         const hasVisibleErr = Array.from(container.querySelectorAll('p.text-rose-600')).some((p) => p.textContent.trim() !== '');
                         const existingFallback = container.querySelector(`.ucpsc-server-inline-err[data-err-for='${baseKey}']`);
                         if (!hasVisibleErr && !existingFallback) {
                             const p = document.createElement('p');
                             p.className = 'ucpsc-server-inline-err text-xs font-medium mt-1.5';
                             p.setAttribute('data-err-for', baseKey);
                             p.style.color = '#e11d48';
                             p.textContent = firstMsg;
                             if (inputEl.type === 'radio' || inputEl.type === 'checkbox') {
                                 container.appendChild(p);
                             } else {
                                 inputEl.insertAdjacentElement('afterend', p);
                             }
                         }
                     });
                 }
             };

             window.__ucpscFocusServerError = (rawKey) => {
                 const { inputEl, cardEl, targetPage } = findFieldTarget(rawKey);
                 if (targetPage !== null && typeof page !== 'undefined') {
                     page = targetPage;
                 } else if (typeof totalPages !== 'undefined' && totalPages > 1) {
                     page = totalPages;
                 }
                 $nextTick(() => {
                     requestAnimationFrame(() => {
                         setTimeout(() => {
                             const scrollTarget = cardEl || inputEl;
                             if (scrollTarget) {
                                 scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
                             }
                             if (inputEl && typeof inputEl.focus === 'function') {
                                 try { inputEl.focus({ preventScroll: true }); } catch (e) {}
                             }
                         }, 120);
                     });
                 });
             };

             if (typeof consentScrolledToBottom !== 'undefined') {
                 consentScrolledToBottom = true;
             }

             const errorKeys = Object.keys(serverErrors);
             errorKeys.forEach((rawKey) => {
                 const msgs = serverErrors[rawKey];
                 const firstMsg = Array.isArray(msgs) ? msgs[0] : String(msgs || '');
                 applyRedHighlight(rawKey, firstMsg);
             });

             if (errorKeys.length > 0) {
                 window.__ucpscFocusServerError(errorKeys[0]);
             } else if (hasSessionError && typeof totalPages !== 'undefined' && totalPages > 1) {
                 page = totalPages;
                 $nextTick(() => {
                     requestAnimationFrame(() => {
                         setTimeout(() => {
                             document.getElementById('ucpsc-server-errors')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                         }, 120);
                     });
                 });
             }
         })()">
        <div class="w-10 h-10 rounded-xl bg-red-100/80 text-red-600 border border-red-200 flex items-center justify-center shrink-0">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/>
                <line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
        </div>
        <div class="space-y-1.5 min-w-0">
            <p class="text-sm font-bold text-red-900" x-text="document.documentElement.lang === 'en' ? 'Form submission could not be completed:' : 'Pengiriman formulir belum berhasil:'">Pengiriman formulir belum berhasil:</p>
            @if(session('error'))
                <p class="text-xs sm:text-sm text-red-700">{{ session('error') }}</p>
            @endif
            @if($errors->any())
                <ul class="list-disc list-inside text-xs sm:text-sm text-red-700 space-y-0.5">
                    @foreach($errors->getMessages() as $errKey => $errMessages)
                        @foreach($errMessages as $err)
                            <li>
                                <button type="button"
                                        @click="window.__ucpscFocusServerError && window.__ucpscFocusServerError(@js($errKey))"
                                        class="text-left hover:underline cursor-pointer">
                                    {{ $err }}
                                </button>
                            </li>
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
