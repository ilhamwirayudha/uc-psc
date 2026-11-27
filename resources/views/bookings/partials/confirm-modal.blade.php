    {{-- ========================================================================= --}}
    {{-- SUB-MODAL: KONFIRMASI KELUAR / BATALKAN SAAT SEDANG DALAM MODE EDIT       --}}
    {{-- STRICT RULE: Dilarang menutup modal saat klik backdrop/overlay            --}}
    {{-- ========================================================================= --}}
    <x-ui.unsaved-changes-modal
        show="showConfirmCloseModal"
        cancel="cancelCloseAttempt()"
        confirm="confirmDiscardAndClose()"
        z-index="z-[120]"
    />
