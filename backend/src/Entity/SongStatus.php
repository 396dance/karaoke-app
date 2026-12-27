<?php

namespace App\Entity;

/** 持ち歌の状態 */
enum SongStatus: string
{
    /** 歌える */
    case Singable = 'singable';

    /** 練習中 */
    case Practicing = 'practicing';
}
