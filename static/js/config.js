window.pageLoadFiles = [
    'Form',
];

window.pageOnLoad = function () {
    $('#s3Form').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });

    function renderStatus(enabled) {
        const $el = $('#s3Status');
        if (enabled) {
            $el.text('当前状态：已启用（新上传的字体/主题会同步到对象存储）');
        } else {
            $el.text('当前状态：未启用（字段未填齐，业务仍走本地盘）');
        }
    }

    $.form.manage('/s3/api/config', '#s3Form', {
        afterSet: function (response) {
            if (response && response.data && typeof response.data.enabled === 'boolean') {
                renderStatus(response.data.enabled);
            }
        },
        afterSubmit: function (res) {
            if (res && res.data && typeof res.data.enabled === 'boolean') {
                renderStatus(res.data.enabled);
            }
        },
    });

    $('#testS3').on('click', function () {
        const $btn = $(this);
        const data = $.form.val('#s3Form');
        $btn.prop('disabled', true);
        $.request.postForm('/s3/api/test', data, function (res) {
            $btn.prop('disabled', false);
            if (res.code === 200) {
                $.toaster.success(res.msg || '连接成功');
            } else {
                $.toaster.error(res.msg || '连接失败');
            }
        }, function () {
            $btn.prop('disabled', false);
            $.toaster.error('请求失败');
        });
    });

    window.pageOnUnLoad = function () {
    };

    return false;
};
