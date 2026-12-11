export const money = (v) => Number(v || 0).toLocaleString('en-US') + '₮';

export const orderStatus = {
    pending: {text: 'Төлбөр шилжүүлэх', color: 'orange'},
    paid: {text: 'Төлөгдсөн', color: 'blue'},
    shipped: {text: 'Хүргэлтэнд гарсан', color: 'cyan'},
    delivered: {text: 'Хүргэгдсэн', color: 'green'},
    cancelled: {text: 'Цуцлагдсан', color: 'red'},
    // Шууд шилжүүлгийн урсгал
    paid_by_user: {text: 'Дэлгүүр шалгаж байна', color: 'purple'},
    confirmed_paid: {text: 'Төлбөр баталгаажсан', color: 'blue'},
    completed: {text: 'Дууссан', color: 'green'},
    disputed: {text: 'Маргаантай', color: 'red'},
};

export const shopStatus = {
    pending: {text: 'Төлбөр шилжүүлэх', color: 'orange'},
    active: {text: 'Идэвхтэй', color: 'green'},
    blocked: {text: 'Хаагдсан', color: 'red'},
};

export const shopRole = {
    3: 'Дэлгүүр',
    5: 'Засварын газар',
};

export const bankRequestStatus = {
    pending: {text: 'Төлбөр шилжүүлэх', color: 'orange'},
    approved: {text: 'Батлагдсан', color: 'green'},
    rejected: {text: 'Татгалзсан', color: 'red'},
    cancelled: {text: 'Цуцлагдсан', color: 'default'},
};

/// Данс: "Хаан банк · 5000123456 · Нэр" (хоосон бол "—")
export const bankText = (name, account, holder) => [name, account, holder].filter(Boolean).join(' · ') || '—';

export const statusTag = (h, map, key) => {
    const s = map[key] || {text: key, color: 'default'};
    return h('Tag', {props: {color: s.color}}, s.text);
};
