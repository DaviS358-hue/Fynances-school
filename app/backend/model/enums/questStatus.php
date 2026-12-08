<?php
//ENUM(''zerado'', 'pendente', 'finalizada')
enum  StatusQuest : string{
    case Pendente = 'pendente';
    case NaoIniciada = 'NaoIniciada';
    case Finalizada = 'finalizada';

}