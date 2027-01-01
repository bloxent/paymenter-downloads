# Writes lang/<l>/t.php of Downloads out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'menu': ('Downloads', 'التنزيلات', 'Downloads', 'Descargas', 'Téléchargements', 'Загрузки', '下载'),
'files': ('Files', 'الملفات', 'Dateien', 'Archivos', 'Fichiers', 'Файлы', '文件'),
'keys': ('Keys', 'المفاتيح', 'Schlüssel', 'Claves', 'Clés', 'Ключи', '密钥'),
'nothing': ('Nothing here yet. Files and keys you buy will be in this place.', 'لا شيء هنا بعد. ستجد هنا الملفات والمفاتيح التي تشتريها.', 'Hier ist noch nichts. Dateien und Schlüssel, die du kaufst, liegen dann hier.', 'Aquí no hay nada todavía. Los archivos y claves que compres estarán aquí.', 'Rien ici pour l’instant. Les fichiers et clés que tu achètes seront ici.', 'Здесь пока пусто. Купленные файлы и ключи появятся здесь.', '这里还没有内容。您购买的文件和密钥会显示在此处。'),
'load': ('Download', 'تنزيل', 'Herunterladen', 'Descargar', 'Télécharger', 'Скачать', '下载'),
'versions': ('All versions', 'كل الإصدارات', 'Alle Versionen', 'Todas las versiones', 'Toutes les versions', 'Все версии', '所有版本'),
'show': ('Show', 'إظهار', 'Zeigen', 'Mostrar', 'Afficher', 'Показать', '显示'),
'hide': ('Hide', 'إخفاء', 'Verbergen', 'Ocultar', 'Masquer', 'Скрыть', '隐藏'),
'copy': ('Copy', 'نسخ', 'Kopieren', 'Copiar', 'Copier', 'Копировать', '复制'),
'copied': ('Copied', 'تم النسخ', 'Kopiert', 'Copiado', 'Copié', 'Скопировано', '已复制'),
'blocked': ('Blocked', 'محظور', 'Gesperrt', 'Bloqueada', 'Bloquée', 'Заблокирован', '已停用'),
'seats': ('Machines: :used of :most', 'الأجهزة: :used من :most', 'Geräte: :used von :most', 'Equipos: :used de :most', 'Machines : :used sur :most', 'Устройства: :used из :most', '设备：:used / :most'),
'seats_any': ('Machines: :used', 'الأجهزة: :used', 'Geräte: :used', 'Equipos: :used', 'Machines : :used', 'Устройства: :used', '设备：:used'),
'machine': ('A machine', 'جهاز', 'Ein Gerät', 'Un equipo', 'Une machine', 'Устройство', '设备'),
'leave': ('Take off', 'إزالة', 'Abmelden', 'Quitar', 'Retirer', 'Отвязать', '移除'),
'leave_sure': ('Take this machine off? Its place becomes empty for another one.', 'إزالة هذا الجهاز؟ سيصبح مكانه متاحاً لجهاز آخر.', 'Dieses Gerät abmelden? Sein Platz wird für ein anderes frei.', '¿Quitar este equipo? Su sitio quedará libre para otro.', 'Retirer cette machine ? Sa place se libère pour une autre.', 'Отвязать это устройство? Место освободится для другого.', '移除此设备？其名额可供其他设备使用。'),
'left': ('The machine is off.', 'تمت إزالة الجهاز.', 'Das Gerät ist abgemeldet.', 'El equipo se quitó.', 'La machine est retirée.', 'Устройство отвязано.', '设备已移除。'),
'yours': ('This copy is made for you and carries your name.', 'هذه النسخة مُعدّة لك وتحمل اسمك.', 'Diese Kopie wird für dich gemacht und trägt deinen Namen.', 'Esta copia se hace para ti y lleva tu nombre.', 'Cette copie est faite pour toi et porte ton nom.', 'Эта копия создаётся для вас и содержит ваше имя.', '此副本专为您制作，并包含您的名字。'),
'later': ('This file cannot be loaded right now. Please try again later.', 'لا يمكن تنزيل هذا الملف الآن. حاول لاحقاً.', 'Diese Datei lässt sich gerade nicht laden. Bitte versuche es später wieder.', 'Este archivo no se puede descargar ahora. Inténtalo más tarde.', 'Ce fichier ne peut pas être téléchargé pour le moment. Réessaie plus tard.', 'Сейчас этот файл нельзя загрузить. Попробуйте позже.', '暂时无法下载此文件，请稍后再试。'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentDownloads/lang/'
for at, l in enumerate(L):
    os.makedirs(here + l, exist_ok=True)
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/t.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
