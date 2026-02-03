<?php
// POCKET CODE DATA STORE - GitHub Pages версия
header('Content-Type: text/plain; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Используем GitHub как хранилище
$github_raw_url = 'https://raw.githubusercontent.com/YOUR_USERNAME/YOUR_REPO/main/data.txt';
$github_api_url = 'https://api.github.com/repos/YOUR_USERNAME/YOUR_REPO/contents/data.txt';

// ЗАМЕНИТЕ ЭТО НА ВАШИ ДАННЫЕ:
$GITHUB_TOKEN = 'ВАШ_GITHUB_TOKEN'; // Создайте в Settings > Developer settings > Personal access tokens
$REPO_OWNER = 'ВАШ_USERNAME';
$REPO_NAME = 'ВАШ_РЕПОЗИТОРИЙ';

// 1. ПОЛУЧИТЬ ДАННЫЕ (GET запрос от Pocket Code)
if(isset($_GET['get'])) {
    $variable_name = $_GET['get'];
    
    // Получаем данные с GitHub
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, str_replace(
        ['YOUR_USERNAME', 'YOUR_REPO'],
        [$REPO_OWNER, $REPO_NAME],
        $github_raw_url
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'PocketCode/1.0');
    $content = curl_exec($ch);
    curl_close($ch);
    
    if($content) {
        $lines = explode("\n", $content);
        foreach($lines as $line) {
            $line = trim($line);
            if(empty($line)) continue;
            
            $parts = explode('=', $line, 2);
            if(count($parts) == 2 && trim($parts[0]) == $variable_name) {
                echo trim($parts[1]);
                exit;
            }
        }
    }
    
    echo ''; // Пустой ответ если не найдено
    exit;
}

// 2. ЗАПИСАТЬ ДАННЫЕ (POST запрос от Pocket Code)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['set'])) {
    $variable_name = $_GET['set'];
    $new_value = trim(file_get_contents('php://input'));
    
    // Читаем текущие данные
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, str_replace(
        ['YOUR_USERNAME', 'YOUR_REPO'],
        [$REPO_OWNER, $REPO_NAME],
        $github_api_url
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'PocketCode/1.0');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: token ' . $GITHUB_TOKEN
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if($http_code == 200) {
        $data = json_decode($response, true);
        $current_content = base64_decode($data['content']);
        $current_sha = $data['sha'];
    } else {
        $current_content = '';
        $current_sha = null;
    }
    
    // Обновляем переменную
    $lines = explode("\n", $current_content);
    $found = false;
    $new_lines = [];
    
    foreach($lines as $line) {
        $line = trim($line);
        if(empty($line)) continue;
        
        $parts = explode('=', $line, 2);
        if(count($parts) == 2 && trim($parts[0]) == $variable_name) {
            $new_lines[] = $variable_name . '=' . $new_value;
            $found = true;
        } else {
            $new_lines[] = $line;
        }
    }
    
    if(!$found) {
        $new_lines[] = $variable_name . '=' . $new_value;
    }
    
    // Сохраняем на GitHub
    $new_content = implode("\n", $new_lines);
    $encoded_content = base64_encode($new_content);
    
    $post_data = [
        'message' => 'Update from Pocket Code: ' . $variable_name,
        'content' => $encoded_content
    ];
    
    if($current_sha) {
        $post_data['sha'] = $current_sha;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, str_replace(
        ['YOUR_USERNAME', 'YOUR_REPO'],
        [$REPO_OWNER, $REPO_NAME],
        $github_api_url
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: token ' . $GITHUB_TOKEN,
        'Content-Type: application/json',
        'User-Agent: PocketCode/1.0'
    ]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    echo 'OK';
    exit;
}

// 3. ВЕБ-ИНТЕРФЕЙС (только для браузера)
if(!isset($_GET['get']) && $_SERVER['REQUEST_METHOD'] != 'POST') {
    // Временно отключаем заголовки для HTML
    header_remove('Content-Type');
    ?>
    <!DOCTYPE html>
    <html>
    <head><meta charset="utf-8"><title>Pocket Code Data Store</title>
    <style>
    body{font-family:Arial;max-width:800px;margin:0 auto;padding:20px;}
    .box{background:#f5f5f5;padding:20px;border-radius:10px;margin:10px 0;}
    input,button{padding:10px;margin:5px;border-radius:5px;}
    input{width:200px;border:1px solid #ddd;}
    button{background:#007acc;color:white;border:none;cursor:pointer;}
    .api{background:#333;color:#0f0;padding:10px;font-family:monospace;}
    </style>
    </head>
    <body>
    <h1>📱 Pocket Code Data Store (GitHub)</h1>
    
    <div class="box">
        <h3>➕ Создать/изменить переменную:</h3>
        <input type="text" id="varName" placeholder="Имя (score, level)">
        <input type="text" id="varValue" placeholder="Значение (100, 3)">
        <button onclick="saveVar()">💾 Сохранить</button>
    </div>
    
    <div class="box">
        <h3>🔍 Тест API для Pocket Code:</h3>
        <input type="text" id="testName" placeholder="Имя переменной">
        <button onclick="testGet()">📥 Тест GET</button>
        <button onclick="testPost()">📤 Тест POST</button>
        <div id="result" style="margin-top:10px;"></div>
    </div>
    
    <div class="box">
        <h3>📖 Как использовать в Pocket Code:</h3>
        <p><strong>URL вашего API:</strong></p>
        <div class="api" id="apiUrl"><?= 'https://'.$_SERVER['HTTP_HOST'].$_SERVER['SCRIPT_NAME'] ?></div>
        
        <p>1. <strong>Чтение:</strong> Get from URL → <code>ВАШ_URL?get=имя_переменной</code></p>
        <p>2. <strong>Запись:</strong> Post to URL → <code>ВАШ_URL?set=имя_переменной</code></p>
        <p>В теле POST отправляйте новое значение</p>
    </div>
    
    <script>
    const baseUrl = '<?= 'https://'.$_SERVER['HTTP_HOST'].$_SERVER['SCRIPT_NAME'] ?>';
    
    function saveVar() {
        const name = document.getElementById('varName').value;
        const value = document.getElementById('varValue').value;
        
        if(!name) return alert('Введите имя переменной');
        
        fetch(baseUrl + '?set=' + encodeURIComponent(name), {
            method: 'POST',
            body: value
        })
        .then(r => r.text())
        .then(t => {
            alert('Сохранено: ' + t);
            document.getElementById('varName').value = '';
            document.getElementById('varValue').value = '';
        });
    }
    
    function testGet() {
        const name = document.getElementById('testName').value;
        if(!name) return alert('Введите имя');
        
        fetch(baseUrl + '?get=' + encodeURIComponent(name))
        .then(r => r.text())
        .then(t => {
            document.getElementById('result').innerHTML = 
                '<strong>Ответ:</strong> "' + t + '"<br>' +
                '<strong>URL:</strong> ' + baseUrl + '?get=' + encodeURIComponent(name);
        });
    }
    
    function testPost() {
        const name = document.getElementById('testName').value;
        const value = prompt('Введите значение для теста:', '100');
        if(value === null) return;
        
        fetch(baseUrl + '?set=' + encodeURIComponent(name), {
            method: 'POST',
            body: value
        })
        .then(r => r.text())
        .then(t => {
            alert('POST результат: ' + t);
        });
    }
    
    // Показать URL
    document.getElementById('apiUrl').textContent = baseUrl;
    </script>
    </body>
    </html>
    <?php
    exit;
}
