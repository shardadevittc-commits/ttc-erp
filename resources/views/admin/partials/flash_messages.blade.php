<div class="flash-message">
    @if(Session::has('success'))
        <div class="alert alert-success d-flex justify-content-between align-items-center"
             style="padding:12px 18px; border-radius:6px; margin-bottom:15px;">
            <span>{{ Session::get('success') }}</span>
            {{-- <button type="button" class="close" data-dismiss="alert" aria-label="Close"
                    style="position:static; float:none; padding:0; margin-left:15px; font-size:24px; opacity:0.7; line-height:1; cursor:pointer;">
                <span aria-hidden="true">&times;</span>
            </button --}}>
        </div>
        {{ Session::forget('success') }}
    @endif

    @if(Session::has('error'))
        <div class="alert alert-danger d-flex justify-content-between align-items-center"
             style="padding:12px 18px; border-radius:6px; margin-bottom:15px;">
            <span>{{ Session::get('error') }}</span>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"
                    style="position:static; float:none; padding:0; margin-left:15px; font-size:24px; opacity:0.7; line-height:1; cursor:pointer;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        {{ Session::forget('error') }}
    @endif
</div>
