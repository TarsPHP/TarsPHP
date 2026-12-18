# TARS-PHP 

TARS-PHP是针对php使用tars二进制协议，以及tars平台整体运维、RPC等一系列能力的解决方案。它主要由如下的几个部分组成：

如果你想要快速的体验tars-server,请进入examples目录,里面有详尽的三种服务的部署guideline和开发guideline
* [tcp server](https://github.com/TarsPHP/TarsPHP/blob/master/examples/tars-tcp-server/README.md)
* [http server](https://github.com/TarsPHP/TarsPHP/blob/master/examples/tars-http-server/README.md)
* [timer server ](https://github.com/TarsPHP/TarsPHP/blob/master/examples/tars-timer-server/README.md)

更多详细文档 参考这里 https://tarsphp.gitbook.io/doc

## tars-client

tars-client中提供了对tars服务进行调用的php能力，包括：

* 调用远程服务的实例；
* 主调上报
* 自动寻址模块

[详细说明](https://github.com/TarsPHP/tars-client/blob/master/README.md)

## tars-server
tars-server提供了底层的server框架,同时支持如下特性

* 基于swoole1.x/2.x/4.x的高性能服务
* 支持tup协议和tars流两种协议模式
* 支持http、tcp、timer三种server
* 上报、监控、日志的集成
* tars平台发布支持

[详细说明](https://github.com/TarsPHP/tars-server/blob/master/README.md)

## tars-config 

从tars平台的配置服务拉取配置文件的能力模块。

[详细说明](https://github.com/TarsPHP/tars-config/blob/master/README.md)

## tars-deploy 

进行tars-server业务代码打包的模块。

[详细说明](https://github.com/TarsPHP/tars-deploy/blob/master/README.md)

## tars-extension

tars底层依赖的php扩展代码
[详细说明](https://github.com/TarsPHP/tars-extension/blob/master/README.md)
 
## tars-log

tars进行远程日志写入的模块
[详细说明](https://github.com/TarsPHP/tars-log/blob/master/README.md)
 
## tars-monitor

tars进行主调上报和特性上报的功能模块
[详细说明](https://github.com/TarsPHP/tars-monitor/blob/master/README.md)
 
## tars-registry
 
tars进行主控寻址的功能模块
[详细说明](https://github.com/TarsPHP/tars-registry/blob/master/README.md)
 
## tars-report
 
tars进行keep-alive服务保活上报的模块
[详细说明](https://github.com/TarsPHP/tars-report/blob/master/README.md)

## tars-utils
 
tars进行配置文件解析的模块
[详细说明](https://github.com/TarsPHP/tars-utils/blob/master/README.md)

## examples

三个实际的tcp、http、timer的server实例和说明:
* [tcp-server](https://github.com/TarsPHP/TarsPHP/tree/master/examples/tars-tcp-server)
* [http-server](https://github.com/TarsPHP/TarsPHP/tree/master/examples/tars-http-server)
* [timer-server](https://github.com/TarsPHP/TarsPHP/tree/master/examples/tars-timer-server) 

## tars2php 

代码自动生成的工具,可以自动生成server和client端的代码。
[详细说明](https://github.com/TarsPHP/tars2php/blob/master/README.md)
 
## tars平台针对php修改说明

与默认模板tars.default相比，php新增了tars.tarsphp.default, 主要添加了如下部分:

```
    <tars>
        ...
        <application>
            <server>
                ...
                php=/data/env/runtime/php-7.1.7/bin/php
                buffer_output_size=12582912
                open_tcp_nodelay=1
                open_eof_check=0
                open_eof_split=0
                task_worker_num=1
                dispatch_mode=2
                daemonize=1
                ...
            </server>
        </application>
        ...
    </tars>
```
* 支持自定义php执行文件（/tars/application/server< php >），默认/usr/bin/php。
* 支持自定义tars_php框架启动文件配置（/tars/application/server< entrance >），默认项目目录下的src/index.php。
* tars平台生成的启动脚本会以entrance为入口文件来执行启停脚本。

在tars-server模块中,三个不同的http、timer、tcp server都需要使用不同的模块,请务必进行新的模板的添加和修改工作!!

## PHP 统一编译器预览

先确认项目安装的 phptars/tars2php 包含 src/tarsc.php。以下为 tars-tcp-server 示例，从示例根目录执行，替换为校验过的 P5 宿主机程序绝对路径。也可在 scripts 目录继续运行 `bash tars2php.sh`。

```sh
export TARSC_EXECUTABLE=/absolute/path/to/tarsc
cd tars
php ../src/vendor/phptars/tars2php/src/tars2php.php ./tars.proto.php
```

- 配置由 PHP 加载，只使用可信配置。相对路径按执行目录解析。tarsFiles 可列出多份 .tars，dstPath 下按 appName/serverName/objName 建目录，classes 存放结构体，tars 存放输入副本。namespacePrefix 只加到 PHP 命名空间。
- withServant 为 true 时生成服务接口，保留协议注解与引用输出参数。为 false 时生成使用 Communicator 和 TUPAPIWrapper 的客户端。HTTP 示例使用 tarsclient.proto.php。两端请使用独立目标目录，同名 Servant.php 会被覆盖。新工具不会清空整个目录，删除或重命名 IDL 后需检查残留文件。
- 也可单独设置 TARSC_BIN。取消两个变量后恢复旧入口，旧工具可能清空目标子目录，请先备份。生成时需要 PHP CLI，实际调用还需要 phptars 扩展和对应运行库。Linux arm64 若负数解码异常，请检查扩展的 char 符号位，本轮使用 `-fsigned-char`。配置文件名中的 proto 不代表 Protobuf，.proto 文件仍由 proto2php.php 处理。
