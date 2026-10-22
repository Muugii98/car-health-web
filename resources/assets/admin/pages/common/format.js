export const money = (v) => Number(v || 0).toLocaleString('en-US') + '₮';

export const orderStatus = {
    pending: {text: 'Хүлээгдэж буй', color: 'orange'},
    paid: {text: 'Төлөгдсөн', color: 'blue'},
    shipped: {text: 'Хүргэлтэнд', color: 'cyan'},
    delivered: {text: 'Хүргэгдсэн', color: 'green'},
    cancelled: {text: 'Цуцлагдсан', color: 'red'},
};

export const shopStatus = {
    pending: {text: 'Хүлээгдэж буй', color: 'orange'},
    active: {text: 'Идэвхтэй', color: 'green'},
    blocked: {text: 'Хаагдсан', color: 'red'},
};

export const statusTag = (h, map, key) => {
    const s = map[key] || {text: key, color: 'default'};
    return h('Tag', {props: {color: s.color}}, s.text);
};
