<?php
// Use the checked-out client and server together with the freshly built extension.
use Tars\client\RequestPacket;
use Tars\client\CommunicatorConfig;
use Tars\client\Communicator;
use Tars\client\TUPAPIWrapper;
use Tars\protocol\TARSProtocol;

require __DIR__.'/../tars2php/tests/client/PHPTest/PHPServer/obj/TestTafServiceServant.php';
foreach (['CommunicatorConfig', 'Communicator', 'Consts', 'Code', 'RequestPacket', 'ResponsePacket', 'PushConnection', 'TUPAPIWrapper'] as $file) {
    require __DIR__."/../tars-client/src/$file.php";
}
require __DIR__.'/../tars-server/src/Code.php';
require __DIR__.'/../tars-server/src/protocol/Protocol.php';
require __DIR__.'/../tars-server/src/protocol/TARSProtocol.php';

function checkRpc($ok, $message) {
    if (!$ok) throw new RuntimeException($message);
}

function readBytes($socket, $length) {
    $data = stream_get_contents($socket, $length);
    checkRpc(strlen($data) === $length, 'Short request');
    return $data;
}

$listener = stream_socket_server('tcp://127.0.0.1:0');
$port = (int)explode(':', stream_socket_get_name($listener, false))[1];
$child = pcntl_fork();
checkRpc($child >= 0, 'Cannot fork');
if ($child === 0) {
    $protocol = new TARSProtocol();
    $params = [
        'inParams' => [['name' => 'text', 'type' => 'string', 'tag' => 1]],
        'outParams' => [['name' => 'echo', 'type' => 'string', 'tag' => 2]],
        'return' => ['type' => 'int', 'tag' => 0],
    ];
    $peer = stream_socket_accept($listener, 5);
    stream_set_timeout($peer, 5);
    // The generated proxy owns its own connection.
    $header = readBytes($peer, 4);
    $packet = $protocol->unpackReq($header.readBytes($peer, unpack('N', $header)[1] - 4));
    checkRpc($packet['sFuncName'] === 'sayHelloWorld' && $packet['sServantName'] === 'PHPTest.PHPServer.obj',
        'Generated proxy targeted the wrong method');
    $hello = [
        'inParams' => [['name' => 'name', 'type' => 'string', 'tag' => 1]],
        'outParams' => [['name' => 'outGreetings', 'type' => 'string', 'tag' => 2]],
        'return' => ['type' => 'void'],
    ];
    $args = $protocol->convertToArgs($hello, $packet);
    $args[1] = 'hello '.$args[0];
    $reply = $protocol->packRsp($hello, $packet, $args, null);
    checkRpc(fwrite($peer, $reply) === strlen($reply), 'Short generated reply');
    fclose($peer);

    $peer = stream_socket_accept($listener, 5);
    stream_set_timeout($peer, 5);
    for ($i = 1; $i <= 4; ++$i) {
        $header = readBytes($peer, 4);
        $packet = $protocol->unpackReq($header.readBytes($peer, unpack('N', $header)[1] - 4));
        checkRpc($packet['iRequestId'] === $i && $packet['sServantName'] === 'Demo.Hello.Obj', 'Bad request');
        if ($packet['sFuncName'] === 'echo') {
            $args = $protocol->convertToArgs($params, $packet);
            $args[1] = $args[0];
            $reply = $protocol->packRsp($params, $packet, $args, strlen($args[0]));
        } else {
            $reply = $protocol->packErrRsp($packet, -3, 'unknown method');
        }
        checkRpc(fwrite($peer, $reply) === strlen($reply), 'Short reply');
    }
    exit(0);
}
fclose($listener);
$config = new CommunicatorConfig();
$config->setRouteInfo([['sIp' => '127.0.0.1', 'iPort' => $port, 'bTcp' => 1]]);
try {
    $client = new ClientServer\servant\PHPTest\PHPServer\obj\TestTafServiceServant($config);
    $client->sayHelloWorld('开发者', $greeting);
    checkRpc($greeting === 'hello 开发者', 'Bad generated output parameter');

    $config->setServantName('Demo.Hello.Obj');
    $connection = new Communicator($config);
    $messages = [];
    $connection->setPushCallback(function ($data) use (&$messages) { $messages[] = $data; });
    foreach ([1 => '', 2 => "中文\0data", 3 => null, 4 => 'after error'] as $id => $value) {
        $request = new RequestPacket();
        $request->_iVersion = 1;
        $request->_iRequestId = $id;
        $request->_servantName = 'Demo.Hello.Obj';
        $request->_funcName = $value === null ? 'unknown' : 'echo';
        $request->_encodeBufs = [TUPAPIWrapper::putString('text', 1, $value ?? '', 1)];
        try {
            $buffer = $connection->invoke($request, 4000);
        } catch (Exception $error) {
            if ($value === null && $error->getCode() === -3) continue;
            throw $error;
        }
        checkRpc($value !== null, 'Missing remote exception');
        checkRpc(TUPAPI::getInt32(0, $buffer, true, 1) === strlen($value), 'Bad return');
        checkRpc(TUPAPIWrapper::getString('echo', 2, $buffer, 1) === $value, 'Bad output');
    }
    checkRpc($messages === [], 'Unexpected push');
} finally {
    unset($connection);
    pcntl_waitpid($child, $status);
}
checkRpc(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'Server failed');
