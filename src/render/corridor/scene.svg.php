    <div class="zhxs-corridor" aria-hidden="true">
        <svg viewBox="0 0 <?= $v['w'] ?> <?= $v['h'] ?>" preserveAspectRatio="none" focusable="false">
            <defs>
                <linearGradient id="zhxsCorLWall" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stop-color="#e8dec7"/>
                    <stop offset="1" stop-color="#e5dbc4"/>
                </linearGradient>
                <!-- 右墙：userSpaceOnUse 固定到绝对坐标，容器再宽也不会把墙根阴影摊薄。
                     340 处 .20 → 440 处 .02（保住原有近墙暗部），440 以外恒定 .02 薄雾。 -->
                <linearGradient id="zhxsCorRWall" gradientUnits="userSpaceOnUse" x1="<?= $v['w'] ?>" y1="0" x2="<?= $v['outR'] ?>" y2="0">
                    <stop offset="0" stop-color="#e3d9c2"/>
                    <stop offset="1" stop-color="#e8dec7"/>
                </linearGradient>
                <!-- 起笔面补纸：按纸面自身纵向曲线取色（228,223,211 → 194,185,166），
                     用来盖住压在接缝上的纸格线，同时不产生第三条色带。 -->
                <linearGradient id="zhxsCorPaper" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="<?= $v['h'] ?>">
                    <stop offset="0" stop-color="#e4dfd3"/>
                    <stop offset="0.0625" stop-color="#e7e2d6"/>
                    <stop offset="0.125" stop-color="#e4ded1"/>
                    <stop offset="0.1875" stop-color="#e0dbcd"/>
                    <stop offset="0.25" stop-color="#dfd9cb"/>
                    <stop offset="0.3125" stop-color="#dfdacb"/>
                    <stop offset="0.375" stop-color="#ded9ca"/>
                    <stop offset="0.4375" stop-color="#dcd8c9"/>
                    <stop offset="0.5" stop-color="#dbd5c6"/>
                    <stop offset="0.5625" stop-color="#d7d2c2"/>
                    <stop offset="0.625" stop-color="#d6cfbe"/>
                    <stop offset="0.6875" stop-color="#d2caba"/>
                    <stop offset="0.75" stop-color="#cec6b6"/>
                    <stop offset="0.8125" stop-color="#cbc3b2"/>
                    <stop offset="0.875" stop-color="#c8bfaf"/>
                    <stop offset="0.9375" stop-color="#c7beac"/>
                    <stop offset="1" stop-color="#bfb5a4"/>
                </linearGradient>
                <linearGradient id="zhxsCorBase" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="1520">
                    <stop offset="0" stop-color="#d8d2c5"/>
                    <stop offset=".6" stop-color="#c9c2b4"/>
                    <stop offset="1" stop-color="#b9ae9d"/>
                </linearGradient>
                <!-- 起笔面（近端切口）：与左墙同曲线但压暗 13 级，读成墙体厚度 -->
                <linearGradient id="zhxsCorRim" gradientUnits="userSpaceOnUse" x1="0" y1="0" x2="0" y2="1520">
                    <stop offset="0" stop-color="#cbc5b8"/>
                    <stop offset=".6" stop-color="#bcb5a7"/>
                    <stop offset="1" stop-color="#aca190"/>
                </linearGradient>
                <linearGradient id="zhxsCorEdge" gradientUnits="userSpaceOnUse" x1="0" y1="<?= $v['inBot'] ?>" x2="0" y2="<?= $v['outBot'] ?>">
                    <stop offset="0" stop-color="#a8946f"/>
                    <stop offset="1" stop-color="#c0ad89"/>
                </linearGradient>
                <linearGradient id="zhxsCorFloor" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#e6dcc5"/>
                    <stop offset="1" stop-color="#e0d6bf"/>
                </linearGradient>
                <linearGradient id="zhxsCorCeil" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#e9dfc8"/>
                    <stop offset="1" stop-color="#eee4cf"/>
                </linearGradient>
                <linearGradient id="zhxsCorEndShade" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#8d7a5d" stop-opacity="0"/>
                    <stop offset="1" stop-color="#8d7a5d" stop-opacity=".04"/>
                </linearGradient>
                <linearGradient id="zhxsCorNiche" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#e9d7b2" stop-opacity=".46"/>
                    <stop offset=".45" stop-color="#e2cfaa" stop-opacity=".26"/>
                    <stop offset="1" stop-color="#cbb894" stop-opacity="0"/>
                </linearGradient>

                <!-- 底部统一渐隐：地面、右墙、墙脚线、地面接缝共用一层遮罩，
                     在 y=1170 之后一起淡出。分开各做会各自硬停在 y=1466。 -->
                <linearGradient id="zhxsCorFadeGrad" gradientUnits="userSpaceOnUse"
                                x1="0" y1="1591" x2="0" y2="1600">
                    <stop offset="0" stop-color="#ffffff"/>
                    <stop offset="1" stop-color="#000000"/>
                </linearGradient>
                <mask id="zhxsCorBottomFade" maskUnits="userSpaceOnUse"
                      x="0" y="0" width="<?= $v['w'] ?>" height="<?= $v['h'] ?>">
                    <rect x="0" y="0" width="<?= $v['w'] ?>" height="<?= $v['h'] ?>" fill="url(#zhxsCorFadeGrad)"/>
                </mask>
            </defs>

            <!--
                走廊 = 一个一点透视盒子，五个面。入口方框（观察者所站平面）为
                (14,0)-(440,1600)，出口为尽头墙 (148,560)-(340,806)。

                面            入口边              出口边              出画方向
                ceiling        y=0   (14→700)     y=<?= $v['outTop'] ?> (<?= $v['outL'] ?>→<?= $v['outR'] ?>)    上
                floor          y=1600(14→773.9)   y=<?= $v['outBot'] ?> (<?= $v['outL'] ?>→<?= $v['outR'] ?>)    下
                lwall          x=14  (0→1600)     x=148 (560→806)    左
                rwall          x=440 (0→989)      x=340 (560→806)    右
                endwall        无（正对镜头）     ——                 ——

                画布高 1600 对应柜底：三个墙脚（左右墙各一条、尽头墙一条）
                都在 y=1600 附近收口，任何一条中途断掉都会被读成「墙没了」。
                任何向右的延伸只能延长 rwall / floor / ceiling 的透视线，
                不允许改 x=14、y=560、y=806、x=148、x=340 与 viewBox 高度。
            -->
            <g mask="url(#zhxsCorBottomFade)">
            <g id="zhxsCorFaceCeiling">
                <path d="M<?= $v['inL'] ?> <?= $v['inTop'] ?> L<?= $v['ceilR'] ?> <?= $v['inTop'] ?> L<?= $v['outR'] ?> <?= $v['outTop'] ?> L<?= $v['outL'] ?> <?= $v['outTop'] ?> Z" fill="url(#zhxsCorBase)"/>
            </g>
            <!-- 地板：右下以墙脚线 (340,806)-(773.9,1600) 收边。
                 墙脚线斜率 1.71，与右墙下沿共线，x><?= $v['rightBotX'] ?> 已出画面底边。 -->
            <g id="zhxsCorFaceFloor">
                <path d="M<?= $v['floorL'] ?> <?= $v['inBot'] ?> L<?= $v['rightBotX'] ?> <?= $v['inBot'] ?> L<?= $v['outR'] ?> <?= $v['outBot'] ?> L<?= $v['outL'] ?> <?= $v['outBot'] ?> Z" fill="url(#zhxsCorBase)"/>
                <!-- 地面：墙脚暗色走边（通长） + 中部横缝 -->
                <g id="zhxsCorFloorTiles">
                    <path d="M<?= $v['walkLIn'] ?> <?= $v['inBot'] ?> L<?= $v['walkLOut'] ?> <?= $v['inBot'] ?> L<?= $v['walkLBack'] ?> <?= $v['outBot'] ?> L<?= $v['outL'] ?> <?= $v['outBot'] ?> Z" fill="url(#zhxsCorEdge)"/>
                    <path d="M<?= $v['walkRIn'] ?> <?= $v['inBot'] ?> L<?= $v['walkROut'] ?> <?= $v['inBot'] ?> L<?= $v['walkRBack'] ?> <?= $v['outBot'] ?> L<?= $v['outR'] ?> <?= $v['outBot'] ?> Z" fill="url(#zhxsCorEdge)"/>
                    <g fill="none" stroke="#3b2b17" stroke-opacity=".44" stroke-width="1.3">
                        <path d="M<?= $v['seams'][0][0] ?> <?= $v['seams'][0][2] ?> L<?= $v['seams'][0][1] ?> <?= $v['seams'][0][2] ?>"/>
                        <path d="M<?= $v['seams'][1][0] ?> <?= $v['seams'][1][2] ?> L<?= $v['seams'][1][1] ?> <?= $v['seams'][1][2] ?>"/>
                        <path d="M<?= $v['seams'][2][0] ?> <?= $v['seams'][2][2] ?> L<?= $v['seams'][2][1] ?> <?= $v['seams'][2][2] ?>"/>
                        <path d="M<?= $v['seams'][3][0] ?> <?= $v['seams'][3][2] ?> L<?= $v['seams'][3][1] ?> <?= $v['seams'][3][2] ?>"/>
                        <path d="M<?= $v['seams'][4][0] ?> <?= $v['seams'][4][2] ?> L<?= $v['seams'][4][1] ?> <?= $v['seams'][4][2] ?>"/>
                    </g>
                    <g fill="none" stroke="#3b2b17" stroke-opacity=".4" stroke-width="1.4">
                        <path d="M<?= $v['walkLOut'] ?> <?= $v['inBot'] ?> L<?= $v['walkLBack'] ?> <?= $v['outBot'] ?>"/>
                        <path d="M<?= $v['walkROut'] ?> <?= $v['inBot'] ?> L<?= $v['walkRBack'] ?> <?= $v['outBot'] ?>"/>
                    </g>
                </g>
            </g>
            <g id="zhxsCorFaceLeftWall">
                <path d="M<?= $v['inL'] ?> <?= $v['inTop'] ?> L<?= $v['outL'] ?> <?= $v['outTop'] ?> L<?= $v['outL'] ?> <?= $v['outBot'] ?> L<?= $v['inL'] ?> <?= $v['inFoot'] ?> Z" fill="url(#zhxsCorBase)"/>
            </g>
            <!-- 右墙：上沿 (340,560)->(2400,-2644.4) 斜率 -1.55556，
                 下沿 (340,806)->(2400,4575.8) 斜率 +1.83（y=1600 处 x=773.9），
                 与原 (340,560)-(700,0)、(340,806)-(440,989) 完全共线。
                 出口边仍是尽头墙右沿 x=340，未动。 -->
            <g id="zhxsCorFaceRightWall">
                <path d="M<?= $v['outR'] ?> <?= $v['outTop'] ?> L<?= $v['w'] ?> <?= $v['rightFarTopY'] ?> L<?= $v['w'] ?> <?= $v['rightFarY'] ?> L<?= $v['outR'] ?> <?= $v['outBot'] ?> Z" fill="url(#zhxsCorBase)"/>
            </g>

            <!-- 近端角落的环境阴影：把房间坐进页面里 -->
            <linearGradient id="zhxsCorAO" gradientUnits="userSpaceOnUse" x1="<?= $v['inL'] ?>" y1="0" x2="900" y2="0">
                <stop offset="0" stop-color="#3b2b17" stop-opacity=".07"/>
                <stop offset=".55" stop-color="#3b2b17" stop-opacity=".02"/>
                <stop offset="1" stop-color="#3b2b17" stop-opacity="0"/>
            </linearGradient>
            
            <!-- 地面、顶面上的接缝（顶面两条：图面同斜率、与墙顶线间隙恒定 35 / 35） -->
            <g fill="none" stroke="#3b2b17" stroke-opacity=".24" stroke-width="1.1">



                <path d="M49 0 L183 <?= $v['outTop'] ?>"/>
                <path d="M742.1 0 L305 <?= $v['outTop'] ?>"/>
            </g>

            <!-- 起笔面左缘：书架右侧让出来的一点墙面 -->
            <rect x="-1.15" y="0" width="15" height="<?= $v['h'] ?>" fill="url(#zhxsCorPaper)"/>
            <path d="M<?= $v['inL'] ?> <?= $v['inTop'] ?> L<?= $v['inL'] ?> <?= $v['inFoot'] ?>" stroke="#3b2b17" stroke-opacity=".72" stroke-width="1.7"/>
            <path d="M0 1384 L<?= $v['inL'] ?> 1384" stroke="#4a3823" stroke-opacity=".24" stroke-width="1"/>
            <!-- 起笔面上边（走廊在这里起步） -->
            <path d="M<?= $v['inL'] ?> <?= $v['inTop'] ?> L<?= $v['inR'] ?> <?= $v['inTop'] ?>" stroke="#3b2b17" stroke-opacity=".72" stroke-width="1.7"/>

            <!-- 四角透视线：起笔面四角 → 尽头墙四角 -->
            <g fill="none" stroke="#3b2b17" stroke-opacity=".74" stroke-width="1.8">
                <path d="M<?= $v['inL'] ?> <?= $v['inTop'] ?> L<?= $v['outL'] ?> <?= $v['outTop'] ?>"/>
                <path d="M<?= $v['inL'] ?> <?= $v['inFoot'] ?> L<?= $v['outL'] ?> <?= $v['outBot'] ?>"/>
                <path d="M<?= $v['ceilR'] ?> <?= $v['inTop'] ?> L<?= $v['outR'] ?> <?= $v['outTop'] ?>"/>
                <path d="M<?= $v['rightBotX'] ?> <?= $v['inBot'] ?> L<?= $v['outR'] ?> <?= $v['outBot'] ?>"/>
                <path d="M<?= $v['outL'] ?> <?= $v['outTop'] ?> L<?= $v['outL'] ?> <?= $v['outBot'] ?>" stroke-opacity=".62"/>
                <path d="M<?= $v['outR'] ?> <?= $v['outTop'] ?> L<?= $v['outR'] ?> <?= $v['outBot'] ?>" stroke-opacity=".62"/>
            </g>

            <!-- 第二隔间：尽头墙左边露出的一窄条书架（侧面朝前，只露一点） -->
            <g>
                <path d="M139 <?= $v['outTop'] ?> L<?= $v['outL'] ?> <?= $v['outTop'] ?> L<?= $v['outL'] ?> <?= $v['outBot'] ?> L139 <?= $v['outBot'] ?> Z" fill="url(#zhxsCorNiche)"/>
                <path d="M139 <?= $v['outTop'] ?> L139 668" stroke="#6a5539" stroke-opacity=".34" stroke-width="1.2"/>
                <g fill="none" stroke="#6a5539" stroke-opacity=".24" stroke-width="1">
                    <path d="M139 624 L<?= $v['outL'] ?> 624"/>
                    <path d="M139 668 L<?= $v['outL'] ?> 668"/>
                </g>
                <g fill="#8a7452" fill-opacity=".15" stroke="none">
                    <rect x="142" y="568" width="2" height="55"/>
                    <rect x="145" y="566" width="3" height="57"/>
                </g>
                <g fill="#8a7452" fill-opacity=".10" stroke="none">
                    <rect x="142" y="631" width="2" height="36"/>
                    <rect x="145" y="633" width="3" height="34"/>
                </g>
            </g>

            <!-- 尽头墙 + 小窗（窗外空着）：走廊唯一正对镜头的面，192×246 -->
            <g id="zhxsCorFaceEndWall">
                <rect x="<?= $v['outL'] ?>" y="<?= $v['outTop'] ?>" width="<?= $v['endW'] ?>" height="<?= $v['endH'] ?>" fill="url(#zhxsCorBase)"
                      stroke="#3b2b17" stroke-opacity=".74" stroke-width="1.8"/>
                <rect x="<?= $v['outL'] ?>" y="<?= $v['outTop'] ?>" width="<?= $v['endW'] ?>" height="<?= $v['endH'] ?>" fill="url(#zhxsCorEndShade)" stroke="none"/>
                <rect x="200" y="609" width="87" height="130" fill="#fffdf4"
                      stroke="#3b2b17" stroke-opacity=".80" stroke-width="1.4"/>
                <path d="M200 609 L287 609" stroke="#fffdf5" stroke-opacity=".7" stroke-width="1.6"/>
                <path d="M200 674 L287 674" stroke="#3b2b17" stroke-opacity=".45" stroke-width="1.1"/>
                <path d="M200 739 L287 739" stroke="#3b2b17" stroke-opacity=".55" stroke-width="1.3"/>
                <!-- 尽头墙的踢脚：压住门板感 -->
                <rect x="<?= $v['outL'] ?>" y="<?= $v['skirtY'] ?>" width="<?= $v['endW'] ?>" height="12" fill="#6a5539" fill-opacity=".08" stroke="none"/>
                <path d="M<?= $v['outL'] ?> <?= $v['skirtY'] ?> L<?= $v['outR'] ?> <?= $v['skirtY'] ?>" stroke="#3b2b17" stroke-opacity=".55" stroke-width="1.3"/>
            </g>


                        <!-- 左侧墙上的门：一门洞贴地，上下边共灭点 (172.2,661.3)
                 近高 633.2 / 远高 381.0，下沿压在墙脚线 14,1544.5->148,806 上（门套近 3.2 / 远 1.9） -->
            <linearGradient id="zhxsCorDoorLeaf" gradientUnits="userSpaceOnUse"
                            x1="<?= $v['doorIn'][6] ?>" y1="<?= $v['doorIn'][7] ?>" x2="<?= $v['doorIn'][2] ?>" y2="<?= $v['doorIn'][3] ?>">
                <stop offset="0" stop-color="#8d7a5d" stop-opacity=".22"/>
                <stop offset="1" stop-color="#8d7a5d" stop-opacity=".09"/>
            </linearGradient>
            <g id="zhxsCorDoor">
                <path d="M<?= $v['doorOut'][0] ?> <?= $v['doorOut'][1] ?> L<?= $v['doorOut'][2] ?> <?= $v['doorOut'][3] ?> L<?= $v['doorOut'][4] ?> <?= $v['doorOut'][5] ?> L<?= $v['doorOut'][6] ?> <?= $v['doorOut'][7] ?> Z" fill="#8d7a5d" fill-opacity=".10"
                      stroke="#3b2b17" stroke-opacity=".72" stroke-width="1.7"/>
                <path d="M<?= $v['doorIn'][0] ?> <?= $v['doorIn'][1] ?> L<?= $v['doorIn'][2] ?> <?= $v['doorIn'][3] ?> L<?= $v['doorIn'][4] ?> <?= $v['doorIn'][5] ?> L<?= $v['doorIn'][6] ?> <?= $v['doorIn'][7] ?> Z" fill="url(#zhxsCorDoorLeaf)"
                      stroke="#3b2b17" stroke-opacity=".60" stroke-width="1.3"/>
                <g fill="none" stroke="#3b2b17" stroke-opacity=".26" stroke-width="1">
                    <path d="M<?= $v['doorIn'][0] ?> 725.2 L<?= $v['doorIn'][2] ?> 702.2"/>
                    <path d="M<?= $v['doorIn'][0] ?> 1000.5 L<?= $v['doorIn'][2] ?> 878.6"/>
                    <path d="M<?= $v['doorMid'][0] ?> <?= $v['doorMid'][1] ?> L<?= $v['doorMid'][2] ?> <?= $v['doorMid'][3] ?>"/>
                </g>
                <circle cx="108" cy="823.1" r="1.5" fill="#3b2b17" fill-opacity=".72"/>
                <circle cx="108" cy="823.1" r="2.6" fill="none" stroke="#3b2b17" stroke-opacity=".26" stroke-width="1"/>
            </g>
            </g>
            <!-- 走廊下沿收口：y=1600（页面地面后沿线同高），从左侧走边右缘 52.3 起，向右接页面那条线 -->
            <path d="M<?= $v['walkLOut'] ?> <?= $v['inBot'] ?> L790 <?= $v['inBot'] ?>" fill="none" stroke="#6e604d" stroke-opacity="1" stroke-width="1.15"/>
        </svg>
    </div>