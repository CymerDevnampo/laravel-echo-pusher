<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Live Chat with Inbox</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo-umd@1.0.2/dist/echo.min.js"></script>

    <style>
        body {
            background: #f9f9f9;
        }

        .chat-container {
            display: flex;
            height: 90vh;
            margin-top: 30px;
            border: 1px solid #ccc;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .sidebar {
            width: 25%;
            background: #f1f1f1;
            border-right: 1px solid #ddd;
            overflow-y: auto;
        }

        .chat-box {
            width: 75%;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            padding: 15px;
            background: #0d6efd;
            color: white;
            font-weight: bold;
        }

        .chat-messages {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            background: #fafafa;
        }

        .message {
            margin-bottom: 10px;
        }

        .message.you {
            text-align: right;
        }

        .chat-input {
            padding: 10px;
            border-top: 1px solid #ddd;
            background: #fff;
        }

        .chat-input input {
            width: 80%;
            padding: 8px;
        }

        .chat-input button {
            padding: 8px 12px;
        }

        .user-item {
            padding: 15px;
            border-bottom: 1px solid #ddd;
            cursor: pointer;
        }

        .user-item:hover {
            background: #eaeaea;
        }

        .user-item.active {
            /* background: #dbe9ff; */
            background: #a6c8ff;
        }
    </style>
</head>

<body class="container">

    <h2 class="my-3 text-center">💬 Live Chat (Laravel + Pusher)</h2>

    <div class="chat-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h5 class="p-3 border-bottom">Inbox</h5>
            @foreach ($users as $user)
                @if ($user->id !== Auth::id())
                    <div class="user-item" data-id="{{ $user->id }}" data-name="{{ $user->name }}">
                        <b>{{ $user->name }}</b>
                    </div>
                @endif
            @endforeach
        </div>

        <!-- Chat Area -->
        <div class="chat-box">
            <div class="chat-header" id="chat-header">Select a user to start chat</div>
            <div class="chat-messages" id="chat-box"></div>

            <div class="chat-input">
                <input type="text" id="message" placeholder="Type a message..."
                    class="form-control d-inline-block">
                <button id="send" class="btn btn-primary">Send</button>
            </div>
        </div>
    </div>

    <script>
        const csrf = $('meta[name="csrf-token"]').attr('content');
        const userId = {{ Auth::user()->id }};
        let receiverId = null;

        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: '{{ env('PUSHER_APP_KEY') }}',
            cluster: '{{ env('PUSHER_APP_CLUSTER') }}',
            forceTLS: true,
            auth: {
                headers: {
                    'X-CSRF-TOKEN': csrf
                }
            }
        });

        window.Echo.private('user.' + userId)
            .listen('MessageSent', (e) => {
                if (receiverId == e.message.sender_id) {
                    $('#chat-box').append('<div class="message"><b>' + e.message.sender.name + ':</b> ' + e.message.message + '</div>');
                } else {
                    $('.user-item[data-id="' + e.message.sender_id + '"]').addClass('active');
                }
                console.log(e);
            });

        // PARA NI DILI MAWALA ANG CONVO INIG REFRESH
        function loadChat(userId) {
            $('#chat-box').html('<p class="text-muted">Loading messages...</p>');
            $.get('/messages/' + userId, function(res) {
                $('#chat-box').html('');
                res.forEach(m => {
                    const cls = m.sender_id === {{ Auth::id() }} ? 'you' : 'them';
                    $('#chat-box').append('<div class="message ' + cls + '"><b>' + (cls === 'you' ? 'You' :
                        m.sender.name) + ':</b> ' + m.message + '</div>');
                });
                $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
            });
        }

        // SELECT KAG USER
        $('.user-item').click(function() {
            $('.user-item').removeClass('active');
            $(this).addClass('active');

            receiverId = $(this).data('id');
            const name = $(this).data('name');
            $('#chat-header').text('Chat with ' + name);
            loadChat(receiverId);
        });

        // Send message
        $('#send').click(function() {
            if (!receiverId) return alert('Select a user first!');
            const message = $('#message').val().trim();
            if (message === '') return;

            $.post('/messages', {
                message,
                receiver_id: receiverId,
                _token: csrf
            }, function(res) {
                $('#chat-box').append('<div class="message you"><b>You:</b> ' + res.message.message +
                    '</div>');
                $('#message').val('');
                $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
            });
        });
    </script>
</body>

</html>
