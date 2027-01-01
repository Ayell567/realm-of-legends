INSERT IGNORE INTO maps
    (id, name, description, width, height, spawn_x, spawn_y)
VALUES
    (1, 'Emerald Village', 'Kampung permulaan yang aman untuk pengembara baharu.', 800, 600, 120, 120),
    (2, 'Shadow Forest', 'Hutan gelap yang dihuni oleh raksasa liar.', 1000, 800, 50, 50);

INSERT IGNORE INTO items
    (id, name, type, description, hp_restore, attack_bonus, defence_bonus, price)
VALUES
    (1, 'Health Potion', 'potion', 'Memulihkan 30 HP semasa perlawanan.', 30, 0, 0, 15),
    (2, 'Wooden Sword', 'weapon', 'Pedang latihan asas.', 0, 5, 0, 25),
    (3, 'Wooden Shield', 'shield', 'Perisai kayu ringan.', 0, 0, 4, 20);

INSERT IGNORE INTO monsters
    (id, map_id, name, hp, attack, defence, xp_reward, gold_reward)
VALUES
    (1, 2, 'Forest Slime', 35, 6, 2, 25, 15),
    (2, 2, 'Wild Goblin', 55, 10, 4, 45, 30);

INSERT IGNORE INTO quests
    (id, title, description, target_monster_id, target_count, xp_reward, gold_reward, reward_item_id)
VALUES
    (1, 'Pembersihan Hutan', 'Kalahkan 3 Forest Slime di Shadow Forest.', 1, 3, 80, 50, 1);
