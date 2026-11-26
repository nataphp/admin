{* Confirmation dialog of <form data-confirm> and hx-confirm. The app's script drives it: it fills
   [data-confirm-question], and the label and tone of [data-confirm-ok], and submits on OK. *}
<dialog id="confirm-modal" class="modal modal-bottom sm:modal-middle">
    <div class="modal-box">
        <div class="flex items-start gap-3">
            <span class="w-10 h-10 rounded-full bg-warning/20 text-warning flex items-center justify-center shrink-0"><i class="fa-solid fa-circle-exclamation"></i></span>
            <div>
                <h3 class="font-semibold">{'Confirm'|__d:'platform_admin'}</h3>
                <p class="mt-1 text-sm text-base-content/70" data-confirm-question></p>
            </div>
        </div>
        <div class="modal-action">
            <form method="dialog"><button class="btn btn-ghost">{'Cancel'|__d:'platform_admin'}</button></form>
            <button type="button" class="btn btn-primary" data-confirm-ok>{'Confirm'|__d:'platform_admin'}</button>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>{'Close'|__d:'platform_admin'}</button></form>
</dialog>
